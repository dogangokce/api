<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Commands;

use Bipanel\Setting\Facades\Setting;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand('cms:api:generate-docs', 'API rotalarından otomatik olarak API dokümantasyonu oluşturur.')]
class GenerateDocumentationCommand extends Command
{
    public function handle(): int
    {
        Setting::forceSet('api_enabled', true)->save();

        $this->call('scribe:generate', [
            '--force' => true,
        ]);

        return self::SUCCESS;
    }
}
