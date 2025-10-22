<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class TelegramNotificationService
{
    private $botToken;
    private $chatId;
    private $client;

    public function __construct()
    {
        $this->botToken = config('telegram.bot_token');
        $this->chatId = config('telegram.chat_id');
        $this->client = new Client(['timeout' => config('telegram.timeout', 10)]);
    }

    public function sendWebhookNotification($webhookType, $trackingId, $status, $orderData = [])
    {
        if (!$this->botToken || !$this->chatId) {
            Log::warning('Telegram bot credentials not configured');
            return false;
        }

        $message = $this->formatWebhookMessage($webhookType, $trackingId, $status, $orderData);

        return $this->sendMessage($message);
    }

    private function formatWebhookMessage($webhookType, $trackingId, $status, $orderData)
    {
        $emoji = $this->getStatusEmoji($status);
        $timestamp = Carbon::now()->format('d-m-Y H:i:s');

        $message = "🚀 *Webhook Executed*\n\n";
        $message .= "📋 *Type:* {$webhookType}\n";
        $message .= "📦 *AWB:* `{$trackingId}`\n";
        $message .= "{$emoji} *Status:* {$status}\n";
        $message .= "🕐 *Time:* {$timestamp}\n";

        if (!empty($orderData['consignee'])) {
            $message .= "👤 *Customer:* {$orderData['consignee']}\n";
        }

        if (!empty($orderData['mobile'])) {
            $message .= "📱 *Mobile:* {$orderData['mobile']}\n";
        }

        if (!empty($orderData['location'])) {
            $message .= "📍 *Location:* {$orderData['location']}\n";
        }

        return $message;
    }

    private function getStatusEmoji($status)
    {
        $status = strtolower($status);

        if (strpos($status, 'delivered') !== false) {
            return '✅';
        } elseif (strpos($status, 'out for delivery') !== false) {
            return '🚚';
        } elseif (strpos($status, 'picked') !== false) {
            return '📦';
        } elseif (strpos($status, 'transit') !== false) {
            return '🚛';
        } elseif (strpos($status, 'rto') !== false) {
            return '🔄';
        } elseif (strpos($status, 'exception') !== false || strpos($status, 'failed') !== false) {
            return '⚠️';
        } elseif (strpos($status, 'cancelled') !== false) {
            return '❌';
        } else {
            return '📊';
        }
    }

    private function sendMessage($message)
    {
        try {
            $url = "https://api.telegram.org/bot{$this->botToken}/sendMessage";

            $response = $this->client->post($url, [
                'json' => [
                    'chat_id' => $this->chatId,
                    'text' => $message,
                    'parse_mode' => 'Markdown'
                ]
            ]);

            $responseData = json_decode($response->getBody()->getContents(), true);

            if ($responseData['ok']) {
                Log::info('Telegram notification sent successfully');
                return true;
            } else {
                Log::error('Telegram API error: ' . json_encode($responseData));
                return false;
            }

        } catch (\Exception $e) {
            Log::error('Failed to send Telegram notification: ' . $e->getMessage());
            return false;
        }
    }

    public function sendCustomMessage($message)
    {
        return $this->sendMessage($message);
    }
}