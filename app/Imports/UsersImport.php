<?php

namespace App\Imports;

use App\Mail\UserAccountCreatedMail;
use App\Models\User;
use App\Services\MailDeliveryService;
use App\Services\ProcessEmailService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader;

class UsersImport
{
    protected array $errors = [];

    protected int $imported = 0;

    protected int $emailed = 0;

    protected array $emailFailures = [];

    public function import(string $filePath, string $type = 'xlsx'): array
    {
        $this->errors = [];
        $this->imported = 0;
        $this->emailed = 0;
        $this->emailFailures = [];

        $reader = $type === 'csv' ? new CsvReader : new Reader;
        $reader->open($filePath);

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $index => $row) {
                if ($index === 1) {
                    continue;
                }

                $cells = $row->toArray();
                $data = [
                    'branch' => $cells[0] ?? '',
                    'password' => $cells[1] ?? 'password',
                    'email' => trim((string) ($cells[2] ?? '')),
                ];

                $validator = Validator::make($data, [
                    'branch' => 'required|string|max:255',
                    'password' => 'required|min:12',
                    'email' => 'nullable|email|max:255',
                ]);

                if ($validator->fails()) {
                    $this->errors[] = "Row {$index}: ".implode(', ', $validator->errors()->all());

                    continue;
                }

                $user = User::create([
                    'username' => User::generateUsername($data['branch'], 'user'),
                    'email' => $data['email'] !== '' ? $data['email'] : null,
                    'branch' => $data['branch'],
                    'password' => Hash::make($data['password']),
                    'is_active' => true,
                    'verified_at' => now(),
                    'profile_completed' => true,
                    'password_changed_at' => now(),
                ]);

                $user->syncRoles(['user']);

                if ($data['email'] !== '') {
                    try {
                        Mail::mailer(MailDeliveryService::broadcastMailerName())
                            ->to($data['email'])
                            ->send(new UserAccountCreatedMail(
                                username: $user->username,
                                plainPassword: $data['password'],
                                loginUrl: route('login'),
                                recipientName: $user->username,
                            ));
                        $this->emailed++;
                    } catch (\Throwable $e) {
                        Log::error('Failed to send imported account email: '.$e->getMessage(), ['user_id' => $user->id]);
                        $this->emailFailures[] = "Row {$index}: credentials email could not be sent";
                    }
                }

                $this->imported++;
            }
        }

        $reader->close();

        ProcessEmailService::notifyAdmins(
            action: 'bulk_user_registration',
            subject: 'User Registration Acknowledgement - Bulk Import',
            title: 'User Registration Acknowledgement',
            intro: 'A bulk user import has been completed on the LOLC insurance portal.',
            sections: [[
                'heading' => 'Import Summary',
                'rows' => [
                    'Users Imported' => (string) $this->imported,
                    'Credentials Emails Sent' => (string) $this->emailed,
                    'Credentials Email Failures' => (string) count($this->emailFailures),
                    'Validation Errors' => (string) count($this->errors),
                ],
            ]],
            paragraphs: ['Dear Administrator,', 'The uploaded user accounts have been processed. Review the import result in the admin users area.'],
            actionUrl: route('admin.users.index'),
            actionLabel: 'Open Users',
        );

        return [
            'imported' => $this->imported,
            'emailed' => $this->emailed,
            'email_failures' => $this->emailFailures,
            'errors' => $this->errors,
        ];
    }
}
