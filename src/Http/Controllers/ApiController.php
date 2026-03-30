<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 *
 * @method static self breadcrumb()
 * @method static self add(string $name, string $url = null)
 * @method static self pageTitle(string $title)
 * @method mixed performUpdate(array $data)
 */

namespace Bipanel\Api\Http\Controllers;

use Bipanel\Api\Forms\Settings\ApiSettingForm;
use Bipanel\Api\Http\Requests\ApiSettingRequest;
use Bipanel\Api\Http\Requests\SendNotificationRequest;
use Bipanel\Api\Services\PushNotificationService;
use Bipanel\Api\Tables\SanctumTokenTable;
use Bipanel\Base\Facades\Assets;
use Bipanel\Base\Http\Responses\BaseHttpResponse;
use Bipanel\Setting\Http\Controllers\SettingController;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * API yapılandırma ve bildirim gönderme işlemlerini yöneten denetleyici.
 *
 * @method $this add(string $name, string $url = null)
 */
class ApiController extends SettingController
{
    public function edit(SanctumTokenTable $sanctumTokenTable)
    {
        $this->pageTitle(trans('packages/api::api.settings'));

        $this->breadcrumb()
            ->add(trans('bipanel/setting::setting.title'), route('settings.index'))
            ->add(trans('packages/api::api.settings'));

        Assets::addScriptsDirectly('vendor/bipanel/packages/api/js/api-settings.js')
            ->addStylesDirectly('vendor/bipanel/packages/api/css/api-settings.css');

        $form = ApiSettingForm::create();

        $sanctumTokenTable->setAjaxUrl(route('api.sanctum-token.index'));

        // JavaScript için çevirileri ekle
        $translations = [
            'api_key_generated' => trans('packages/api::api.api_key_generated'),
            'api_key_copied' => trans('packages/api::api.api_key_copied'),
            'api_key_edit_enabled' => trans('packages/api::api.api_key_edit_enabled'),
            'notification_sending' => trans('packages/api::api.notification_sending'),
            'notification_sent_success' => trans('packages/api::api.notification_sent_success'),
            'notification_sent_error' => trans('packages/api::api.notification_sent_error'),
            'file_uploaded_successfully' => trans('packages/api::api.file_uploaded_successfully'),
            'file_removed_successfully' => trans('packages/api::api.file_removed_successfully'),
            'invalid_json_file' => trans('packages/api::api.invalid_json_file'),
            'file_upload_error' => trans('packages/api::api.file_upload_error'),
            'file_remove_error' => trans('packages/api::api.file_remove_error'),
            'send_notification' => trans('packages/api::api.send_notification'),
            'your_api_key_here' => trans('packages/api::api.your_api_key_here'),
            'file_size_too_large' => trans('packages/api::api.file_size_too_large'),
            'confirm_remove_service_account' => trans('packages/api::api.confirm_remove_service_account'),
            'service_account_file_label' => trans('packages/api::api.service_account_file_label'),
            'just_uploaded' => trans('packages/api::api.just_uploaded'),
            'service_account_not_uploaded' => trans('packages/api::api.service_account_not_uploaded'),
            'please_enter_notification_title' => trans('packages/api::api.please_enter_notification_title'),
            'please_enter_notification_message' => trans('packages/api::api.please_enter_notification_message'),
            'notification_error_occurred' => trans('packages/api::api.notification_error_occurred'),
            'sent_to_devices' => trans('packages/api::api.sent_to_devices'),
            'failed_devices' => trans('packages/api::api.failed_devices'),
            'will_send_to_devices' => trans('packages/api::api.will_send_to_devices'),
            'close' => trans('packages/api::api.close'),
        ];

        return view('packages/api::settings', compact('form', 'sanctumTokenTable', 'translations'));
    }

    public function update(ApiSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }

    public function sendNotification(SendNotificationRequest $request, BaseHttpResponse $response)
    {
        $pushService = new PushNotificationService();

        // Bildirim verilerini doğrula
        $errors = $pushService->validateNotification($request->validated());
        if (! empty($errors)) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.validation_failed', ['errors' => implode(', ', $errors)]))
                ->setCode(422);
        }

        $notification = [
            'title' => $request->input('title'),
            'message' => $request->input('message'),
            'action_url' => $request->input('action_url'),
            'image_url' => $request->input('image_url'),
        ];

        $target = $request->input('target', 'all');

        // Hedefe göre bildirim gönder
        $result = match ($target) {
            'android' => $pushService->sendToPlatform('android', $notification),
            'ios' => $pushService->sendToPlatform('ios', $notification),
            'customers' => $pushService->sendToUserType('customer', $notification),
            default => $pushService->sendToAll($notification),
        };

        if ($result['success']) {
            return $response
                ->setData($result)
                ->setMessage($result['message']);
        } else {
            return $response
                ->setError()
                ->setData($result)
                ->setMessage($result['message'])
                ->setCode(400);
        }
    }

    public function getDeviceTokensStats(BaseHttpResponse $response)
    {
        $pushService = new PushNotificationService();
        $stats = $pushService->getDeviceTokensCount();

        return $response->setData($stats);
    }

    public function uploadServiceAccount(Request $request, BaseHttpResponse $response)
    {
        $request->validate([
            'service_account_file' => ['required', 'file', 'mimes:json', 'max:2048'], // Maksimum 2MB
        ], [
            'service_account_file.required' => trans('packages/api::api.service_account_file_required'),
            'service_account_file.file' => trans('packages/api::api.uploaded_file_invalid'),
            'service_account_file.mimes' => trans('packages/api::api.service_account_file_mimes'),
            'service_account_file.max' => trans('packages/api::api.service_account_file_max'),
        ]);

        try {
            $file = $request->file('service_account_file');

            // JSON içeriğini doğrula
            $content = file_get_contents($file->getPathname());
            $json = json_decode($content, true);

            if (! $json) {
                return $response
                    ->setError()
                    ->setMessage(trans('packages/api::api.invalid_json_format'))
                    ->setCode(422);
            }

            if (! isset($json['type']) || $json['type'] !== 'service_account') {
                return $response
                    ->setError()
                    ->setMessage(trans('packages/api::api.not_valid_firebase_service_account'))
                    ->setCode(422);
            }

            // Firebase servis hesabı için gerekli alanlar
            $requiredFields = ['project_id', 'private_key_id', 'private_key', 'client_email', 'client_id', 'auth_uri', 'token_uri'];
            $missingFields = [];

            foreach ($requiredFields as $field) {
                if (empty($json[$field])) {
                    $missingFields[] = $field;
                }
            }

            if (! empty($missingFields)) {
                return $response
                    ->setError()
                    ->setMessage(trans('packages/api::api.missing_required_fields', ['fields' => implode(', ', $missingFields)]))
                    ->setCode(422);
            }

            // Varsa eski servis hesabı dosyasını kaldır
            $oldPath = setting('fcm_service_account_path');
            if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }

            // Yoksa firebase dizinini oluştur
            if (! Storage::disk('local')->exists('firebase')) {
                Storage::disk('local')->makeDirectory('firebase');
            }

            // Daha iyi tanımlama için proje kimliğiyle dosya adı oluştur
            $projectId = $json['project_id'];
            $timestamp = time();
            $filename = "firebase/service-account-{$projectId}-{$timestamp}.json";

            // Dosyayı kaydet
            Storage::disk('local')->put($filename, $content);

            // Ayarı güncelle
            setting()->set('fcm_service_account_path', $filename)->save();

            return $response
                ->setData([
                    'path' => $filename,
                    'filename' => basename($filename),
                    'project_id' => $projectId,
                    'client_email' => $json['client_email'],
                ])
                ->setMessage(trans('packages/api::api.service_account_uploaded'));

        } catch (Exception $e) {
            logger()->error('Failed to upload service account file', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.service_account_upload_failed', ['error' => $e->getMessage()]))
                ->setCode(500);
        }
    }

    public function removeServiceAccount(BaseHttpResponse $response)
    {
        try {
            $currentPath = setting('fcm_service_account_path');

            if ($currentPath && Storage::disk('local')->exists($currentPath)) {
                Storage::disk('local')->delete($currentPath);
            }

            // Ayarı temizle
            setting()->set('fcm_service_account_path', '')->save();

            return $response
                ->setMessage(trans('packages/api::api.service_account_removed'));

        } catch (Exception $e) {
            logger()->error('Failed to remove service account file', [
                'error' => $e->getMessage(),
                'path' => setting('fcm_service_account_path'),
            ]);

            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.service_account_remove_failed', ['error' => $e->getMessage()]))
                ->setCode(500);
        }
    }
}
