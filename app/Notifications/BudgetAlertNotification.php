<?php

namespace App\Notifications;

use App\Models\Budget;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BudgetAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Budget $budget,
        public string $alertType,
        public float $percentage,
        public float $spent,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $budgetAmount = (float) $this->budget->amount;
        $remaining = max($budgetAmount - $this->spent, 0);

        $subject = match ($this->alertType) {
            'exceeded' => "Budget exceeded: {$this->budget->name}",
            'daily_reminder' => "Reminder: {$this->budget->name} budget is over its limit",
            default => "Budget alert: {$this->budget->name} is {$this->percentage}% used",
        };

        $message = (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$notifiable->first_name}!");

        if ($this->alertType === 'exceeded') {
            $message->line("Your **{$this->budget->name}** budget has been exceeded.")
                ->line('You have spent **'.number_format($this->spent, 2).'** out of your **'.number_format($budgetAmount, 2).'** budget ('.$this->percentage.'% used).')
                ->line('Please review your spending and consider pausing discretionary expenses for the rest of the period.');
        } elseif ($this->alertType === 'daily_reminder') {
            $message->line("This is a daily reminder that your **{$this->budget->name}** budget is over its limit.")
                ->line('You have spent **'.number_format($this->spent, 2).'** out of your **'.number_format($budgetAmount, 2).'** budget ('.$this->percentage.'% used).')
                ->line('Consider adjusting your spending habits to get back on track.');
        } else {
            $message->line("Your **{$this->budget->name}** budget has reached **{$this->percentage}%** of its limit.")
                ->line('You have spent **'.number_format($this->spent, 2).'** out of your **'.number_format($budgetAmount, 2).'** budget.')
                ->line('You have **'.number_format($remaining, 2).'** remaining. Keep an eye on your spending!');
        }

        return $message
            ->action('View Dashboard', url('/dashboard'))
            ->line('Thank you for using EFBAS!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'budget_id' => $this->budget->id,
            'budget_name' => $this->budget->name,
            'alert_type' => $this->alertType,
            'percentage' => $this->percentage,
            'spent' => $this->spent,
        ];
    }
}
