<?php

namespace App\Notifications;

use App\Models\WalletTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class WalletTransactionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public WalletTransaction $transaction;

    /**
     * Create a new notification instance.
     */
    public function __construct(WalletTransaction $transaction)
    {
        $this->transaction = $transaction;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $type = ucfirst($this->transaction->type); // Credit or Debit
        $amount = number_format($this->transaction->amount, 2);
        $description = $this->transaction->description ?? 'No description provided';

        $mail = (new MailMessage)
            ->subject("Wallet {$type} - ₹{$amount}")
            ->greeting("Hello {$notifiable->name}!")
            ->line("A {$type} transaction of ₹{$amount} has been processed on your wallet.")
            ->line("Description: {$description}")
            ->line("Current Balance: ₹" . number_format($this->transaction->wallet->balance, 2));

        // Attach PDF if available
        if ($this->transaction->pdf_path && Storage::disk('private')->exists($this->transaction->pdf_path)) {
            $pdfPath = Storage::disk('private')->path($this->transaction->pdf_path);
            $mail->attach($pdfPath, [
                'as' => 'Policy_Certificate.pdf',
                'mime' => 'application/pdf',
            ]);
        }

        return $mail->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'transaction_id' => $this->transaction->id,
            'type' => $this->transaction->type,
            'amount' => $this->transaction->amount,
            'description' => $this->transaction->description,
            'pdf_path' => $this->transaction->pdf_path,
            'balance_after' => $this->transaction->wallet->balance,
        ];
    }
}
