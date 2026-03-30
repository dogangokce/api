<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Supports;

use App\Models\User;
use Bipanel\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;

class ApiHelper
{
    public function modelName(): string
    {
        return (string) $this->getConfig('model', User::class);
    }

    public function setModelName(string $modelName): self
    {
        config(['packages.api.api.provider.model' => $modelName]);

        return $this;
    }

    public function guard(): ?string
    {
        return $this->getConfig('guard');
    }

    public function passwordBroker(): ?string
    {
        return $this->getConfig('password_broker');
    }

    public function getConfig(string $key, $default = null): ?string
    {
        return config('packages.api.api.provider.' . $key, $default);
    }

    public function setConfig(array $config)
    {
        return config(['packages.api.api.provider' => $config]);
    }

    public function newModel(): Model
    {
        $model = $this->modelName();

        if (! $model || ! class_exists($model)) {
            return new BaseModel();
        }

        return new $model();
    }

    public function getTable(): string
    {
        return $this->newModel()->getTable();
    }

    public function enabled(): bool
    {
        return setting('api_enabled', 0) == 1;
    }

    public function getApiKey(): ?string
    {
        $apiKey = setting('api_key');

        return $apiKey ? trim($apiKey) : null;
    }

    public function hasApiKey(): bool
    {
        return ! empty($this->getApiKey());
    }
}
