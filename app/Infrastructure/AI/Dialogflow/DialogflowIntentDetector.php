<?php

declare(strict_types=1);

namespace App\Infrastructure\AI\Dialogflow;

use App\Application\Dialogflow\Contracts\IntentDetectorContract;
use App\Application\Dialogflow\DTO\DetectedIntent;
use App\Application\Dialogflow\DTO\DetectIntentInput;
use App\Exceptions\DialogflowUnavailableException;
use Google\Auth\ApplicationDefaultCredentials;
use Illuminate\Support\Facades\Http;

final class DialogflowIntentDetector implements IntentDetectorContract
{
    public function detect(DetectIntentInput $input): DetectedIntent
    {
        $projectId  = (string) config('services.dialogflow.project_id');
        $languageCode = (string) config('services.dialogflow.language_code');
        $threshold  = (float) config('services.dialogflow.confidence_threshold');

        $sessionId = $this->resolveSessionId($input->conversationId);
        $token     = $this->getAccessToken();

        $url = "https://dialogflow.googleapis.com/v2/projects/{$projectId}/agent/sessions/{$sessionId}:detectIntent";

        try {
            $response = Http::withToken($token)
                ->post($url, [
                    'queryInput' => [
                        'text' => [
                            'text'         => $input->prompt,
                            'languageCode' => $languageCode,
                        ],
                    ],
                ]);

            if ($response->failed()) {
                throw new \RuntimeException('Dialogflow API error: ' . $response->body());
            }
        } catch (\Exception $exception) {
            throw DialogflowUnavailableException::forUpstreamFailure($exception->getMessage());
        }

        $queryResult = $response->json('queryResult');
        $intentName  = $queryResult['intent']['displayName'] ?? '';
        $action      = $queryResult['action'] ?? '';
        $confidence  = (float) ($queryResult['intentDetectionConfidence'] ?? 0.0);
        $parameters  = $queryResult['parameters'] ?? [];

        return new DetectedIntent(
            action: $action,
            intentName: $intentName,
            confidence: $confidence,
            parameters: $parameters,
            passesThreshold: $confidence >= $threshold,
        );
    }

    private function resolveSessionId(?string $conversationId): string
    {
        if ($conversationId !== null && $conversationId !== '') {
            return substr(hash('sha256', $conversationId), 0, 32);
        }

        return bin2hex(random_bytes(16));
    }

    private function getAccessToken(): string
    {   
    $credentials = ApplicationDefaultCredentials::getCredentials(
        'https://www.googleapis.com/auth/cloud-platform'
    );

    $token = $credentials->fetchAuthToken();

    return $token['access_token'] ?? throw new \RuntimeException('No se pudo obtener el token de Google.');
    }
}