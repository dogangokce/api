<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Forms;

use Bipanel\Api\Http\Requests\StoreSanctumTokenRequest;
use Bipanel\Api\Models\PersonalAccessToken;
use Bipanel\Base\Forms\FieldOptions\NameFieldOption;
use Bipanel\Base\Forms\Fields\TextField;
use Bipanel\Base\Forms\FormAbstract;

/**
 * @method static self create()
 * @method self setupModel(\Illuminate\Database\Eloquent\Model $model)
 * @method self setValidatorClass(string $validatorClass)
 * @method self add(string $name, string $type, array $options = [], bool $overwrite = false)
 * @method string renderForm()
 */
class SanctumTokenForm extends FormAbstract
{
    public function buildForm(): void
    {
        $this
            ->setupModel(new PersonalAccessToken())
            ->setValidatorClass(StoreSanctumTokenRequest::class)
            ->add('name', TextField::class, NameFieldOption::make()->toArray());
    }
}
