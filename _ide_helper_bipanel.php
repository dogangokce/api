<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\ACL\Models {
    class User extends \Illuminate\Foundation\Auth\User {}
}

namespace App\Models {
    class User extends \Illuminate\Foundation\Auth\User {
        public $email_verify_token;
    }
}

namespace Bipanel\Base\Http\Controllers {
    class BaseController extends \Illuminate\Routing\Controller {}
}

namespace Bipanel\Setting\Http\Controllers {
    class SettingController extends \Bipanel\Base\Http\Controllers\BaseController {
        /** @return $this */
        public function pageTitle($title) { return $this; }
        /** @return $this */
        public function breadcrumb() { return $this; }
        /** @return $this */
        public function add($name, $url = null) { return $this; }
        /** @return mixed */
        public function performUpdate($data) { return null; }
    }
}

namespace Bipanel\ACL\Traits {
    trait SendsPasswordResetEmails {
        public function validateEmail($request) {}
        public function sendResetLinkResponse($request, $response) {}
        public function sendResetLinkFailedResponse($request, $response) {}
    }
}

namespace Bipanel\Api\Forms\Settings {
    class ApiSettingForm {
        /** @return static */
        public static function create() { return new static; }
    }
}

namespace Bipanel\Media\Facades {
    class RvMedia {
        /** @return array */
        public static function imageValidationRule() { return []; }
        /** @return array */
        public static function handleUpload($file, $folderId, $folderPath) { return []; }
    }
}

namespace Bipanel\Base\Facades {
    class BaseHelper {
        /** @return array */
        public static function getPhoneValidationRule($optional = false) { return []; }
        /** @return string */
        public static function getDateFormat() { return 'Y-m-d'; }
        /** @return string */
        public static function getAdminPrefix() { return 'admin'; }
    }
    class AdminHelper {
        /** @return string */
        public static function getAdminPrefix() { return 'admin'; }
        /** @return void */
        public static function registerRoutes($callback) {}
    }
    class Assets {
        /** @return static */
        public static function addScriptsDirectly($path) { return new static; }
        /** @return static */
        public static function addStylesDirectly($path) { return new static; }
    }
    class PanelSectionManager {
        /** @return static */
        public static function default() { return new static; }
        /** @return static */
        public static function beforeRendering($callback) { return new static; }
        /** @return static */
        public function registerItem($section, $callback) { return $this; }
    }
}

namespace Bipanel\Base\Http\Responses {
    class BaseHttpResponse extends \Symfony\Component\HttpFoundation\Response {
        /** @return static */
        public function setError() { return $this; }
        /** @return static */
        public function setMessage($message) { return $this; }
        /** @return static */
        public function setData($data) { return $this; }
        /** @return static */
        public function setCode($code) { return $this; }
    }
}

namespace Bipanel\Support\Http\Requests {
    class Request extends \Illuminate\Foundation\Http\FormRequest {}
}

namespace Bipanel\Base\Models\Concerns {
    trait HasUuidsOrIntegerIds {}
    trait HasMetadata {}
    trait HasBaseEloquentBuilder {}
}

namespace Bipanel\Base\Models {
    class BaseModel extends \Illuminate\Database\Eloquent\Model {
        /** @return \Illuminate\Database\Eloquent\Builder */
        public static function query() { return parent::query(); }
    }
}

namespace Bipanel\Table\Abstracts {
    class TableAbstract {
        /** @return static */
        public function setAjaxUrl($url) { return $this; }
        public function setup() {}
        /** @return static */
        public function setView($view) { return $this; }
        /**
         * @param string|object $model
         * @return static
         */
        public function model($model) { return $this; }
        /** @return static */
        public function addHeaderAction($action) { return $this; }
        /** @return static */
        public function addAction($action) { return $this; }
        /** @return static */
        public function addColumns($columns) { return $this; }
        /** @return static */
        public function addBulkAction($action) { return $this; }
        /** @return static */
        public function queryUsing($callback) { return $this; }
        /** @return string */
        public function renderTable() { return ''; }
    }
}

namespace Bipanel\Table\Actions {
    class DeleteAction {
        /** @return self */
        public static function make(): self { return new self(); }
        /** @return self */
        public function route(string $route): self { return $this; }
    }
}

namespace Bipanel\Table\HeaderActions {
    class CreateHeaderAction {
        /** @return self */
        public static function make(): self { return new self(); }
        /** @return self */
        public function route(string $route): self { return $this; }
    }
}

namespace Bipanel\Table\BulkActions {
    class DeleteBulkAction {
        /** @return static */
        public static function make() { return new static; }
    }
}

namespace Bipanel\Table\Columns {
    class Column {
        /** @return static */
        public static function make($name = null) { return new static; }
        /** @return static */
        public function label($label) { return $this; }
    }
    class IdColumn extends Column {}
    class NameColumn extends Column {}
    class DateTimeColumn extends Column {}
    class CreatedAtColumn extends Column {}
}

namespace Bipanel\Base\Forms {
    class FormAbstract {
        /** @return static */
        public static function create() { return new static; }
        /** @return static */
        public function setupModel($model) { return $this; }
        /** @return static */
        public function setValidatorClass(string $validatorClass) { return $this; }
        /** @return static */
        public function add(string $name, string $type, array $options = [], bool $overwrite = false) { return $this; }
        /** @return \Illuminate\Contracts\View\View|\Illuminate\Http\JsonResponse|string */
        public function renderForm() { return ''; }
    }
}

namespace Bipanel\Base\Forms\Fields {
    class TextField {}
    class OnOffCheckboxField {}
    class HtmlField {}
    class AlertField {}
    class OnOffField {}
}

namespace Bipanel\Base\Forms\FieldOptions {
    class NameFieldOption {
         /** @return static */
        public static function make() { return new static; }
        /** @return static */
        public function label($label) { return $this; }
        /** @return array */
        public function toArray() { return []; }
    }
    class TextFieldOption {
         /** @return static */
        public static function make() { return new static; }
        /** @return static */
        public function label($label) { return $this; }
        /** @return static */
        public function helperText($text) { return $this; }
        /** @return static */
        public function placeholder($text) { return $this; }
        /** @return static */
        public function value($value) { return $this; }
        /** @return array */
        public function toArray() { return []; }
    }
    class OnOffFieldOption {
         /** @return static */
        public static function make() { return new static; }
        /** @return static */
        public function label($label) { return $this; }
        /** @return static */
        public function helperText($text) { return $this; }
        /** @return static */
        public function value($value) { return $this; }
        /** @return array */
        public function toArray() { return []; }
    }
    class HtmlFieldOption {
         /** @return static */
        public static function make() { return new static; }
        /** @return static */
        public function content($content) { return $this; }
        /** @return array */
        public function toArray() { return []; }
    }
    class AlertFieldOption {
         /** @return static */
        public static function make() { return new static; }
        /** @return static */
        public function type($type) { return $this; }
        /** @return static */
        public function content($content) { return $this; }
        /** @return array */
        public function toArray() { return []; }
    }
}

namespace Bipanel\Setting\Forms {
    class SettingForm extends \Bipanel\Base\Forms\FormAbstract {
        /** @return void */
        public function setup() {}
        /** @return static */
        public function setValidatorClass($class) { return $this; }
        /** @return static */
        public function setSectionTitle($title) { return $this; }
        /** @return static */
        public function setSectionDescription($description) { return $this; }
        /** @return static */
        public function contentOnly() { return $this; }
        /** @return static */
        public function add(string $name, string $type, array $options = [], bool $overwrite = false) { return $this; }
        /** @return static */
        public function addOpenCollapsible($name, $value, $condition) { return $this; }
        /** @return static */
        public function addCloseCollapsible($name, $value) { return $this; }
        /** @return static */
        public function when($condition, $callback) { return $this; }
    }
}

namespace Bipanel\Setting\Supports {
    class SettingStore {
        public function set($key, $value) { return $this; }
        public function save() { return $this; }
    }
}

namespace Bipanel\Setting\Facades {
    class Setting {
        /** @return mixed */
        public static function get($key, $default = null) { return null; }
        /** @return static */
        public static function forceSet($key, $value) { return new static; }
        /** @return static */
        public function save() { return $this; }
    }
}

namespace Bipanel\Setting\PanelSections {
    class SettingCommonPanelSection {}
}

namespace Bipanel\Base\PanelSections {
    class PanelSectionItem {
         /** @return static */
        public static function make($id) { return new static; }
        /** @return static */
        public function setTitle($title) { return $this; }
        /** @return static */
        public function withDescription($description) { return $this; }
        /** @return static */
        public function withIcon($icon) { return $this; }
        /** @return static */
        public function withPriority($priority) { return $this; }
        /** @return static */
        public function withRoute($route) { return $this; }
    }
}

namespace Bipanel\Base\Supports {
    class ServiceProvider extends \Illuminate\Support\ServiceProvider {
        /** @return static */
        public function setNamespace($namespace) { return $this; }
        /** @return static */
        public function loadRoutes($routes = []) { return $this; }
        /** @return static */
        public function loadAndPublishConfigurations($configs = []) { return $this; }
        /** @return static */
        public function loadAndPublishTranslations() { return $this; }
        /** @return static */
        public function loadMigrations() { return $this; }
        /** @return static */
        public function loadAndPublishViews() { return $this; }
        /** @return static */
        public function publishAssets() { return $this; }
    }
    class BaseSeeder extends \Illuminate\Database\Seeder {
        /** @var \Illuminate\Console\Command */
        public $command;

        /** @return void */
        public function finished() {}
        
        /** @return \Faker\Generator */
        public function fake() { return new \Faker\Generator(); }
    }
}

namespace Bipanel\Base\Traits {
    trait LoadAndPublishDataTrait {
        /** @return string */
        public function getPath($path = null) { return ''; }
        /** @return static */
        public function setNamespace($namespace) { return $this; }
        /** @return static */
        public function loadRoutes($routes = []) { return $this; }
        /** @return static */
        public function loadAndPublishConfigurations($configs = []) { return $this; }
        /** @return static */
        public function loadAndPublishTranslations() { return $this; }
        /** @return static */
        public function loadMigrations() { return $this; }
        /** @return static */
        public function loadAndPublishViews() { return $this; }
        /** @return static */
        public function publishAssets() { return $this; }
    }
}

namespace Bipanel\Base\Contracts {
    interface BaseModel {}
}

namespace Bipanel\Base\Http\Actions {
    class DeleteResourceAction extends \Illuminate\Routing\Controller {
        /** @return static */
        public static function make($model) { return new static; }
    }
}

namespace Bipanel\Base\Rules {
    class OnOffRule {}
}

namespace Bipanel\Base\Events {
    class SystemUpdateDBMigrated {}
}

namespace Bipanel\Ecommerce\Models {
    class Customer extends \Illuminate\Database\Eloquent\Model {}
}

namespace Laravel\Sanctum {
    class PersonalAccessToken extends \Illuminate\Database\Eloquent\Model {}
    class Sanctum {
        public static function usePersonalAccessTokenModel($model) {}
    }
}

namespace Bipanel\Api\Models {
    class PersonalAccessToken extends \Illuminate\Database\Eloquent\Model {}
}

namespace Illuminate\Foundation\Http {
    class FormRequest {
        /** @return array */
        public function validated() { return []; }
        /** @return mixed */
        public function input($key = null, $default = null) { return null; }
        /** @return array */
        public function only($keys) { return []; }
        /** @return array */
        public function validate($rules, ...$params) { return []; }
        /** @return mixed */
        public function file($key = null, $default = null) { return null; }
    }
}

namespace Illuminate\Routing {
    class Controller {
        /** @return static */
        public function pushMiddlewareToGroup($group, $middleware) { return $this; }
    }
}

namespace Illuminate\Database\Eloquent {
    class Model {
        /** @return string */
        public function getTable() { return ''; }
        public function save() {}
        /** @return static */
        public static function truncate() { return new static; }
        /** @return static */
        public function update($attributes = []) { return $this; }
        /** @return static */
        public function increment($column, $amount = 1, array $extra = []) { return $this; }
    }
    class Builder {
        /** @return static */
        public function select($columns = []) { return $this; }
        /** @return \Illuminate\Database\Eloquent\Collection */
        public function get($columns = ['*']) { return new Collection(); }
    }
}

namespace Illuminate\Foundation\Auth {
    class User extends \Illuminate\Database\Eloquent\Model {
        public function hasVerifiedEmail() { return true; }
        public function sendEmailVerificationNotification() {}
    }
}

namespace Illuminate\Support {
    class Arr {
        /** @return mixed */
        public static function first($array, $callback = null, $default = null) { return null; }
        /** @return mixed */
        public static function random($array, $number = null) { return null; }
    }
}

namespace Illuminate\Log {
    class Logger {
        public function __construct() {}
        public function error($message, array $context = []) {}
        public function info($message, array $context = []) {}
        public function warning($message, array $context = []) {}
    }
}

namespace Illuminate\View {
    class View {
        public function __construct() {}
        public function render() { return ''; }
    }
}

namespace Illuminate\Contracts\Validation {
    interface Validator {
        /** @return \Illuminate\Support\MessageBag */
        public function errors();
    }
}

namespace {
    /**
     * Ayar değerini alır veya atar.
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function setting($key = null, $default = null) {
        return $key === null
            ? new \Bipanel\Setting\Supports\SettingStore()
            : '';
    }
    
    /** @return string */
    function trans($key = null, $replace = [], $locale = null) { return ''; }
    
    /** @return string */
    function route($name, $parameters = [], $absolute = true) { return ''; }
    
    /** @return \Illuminate\View\View */
    function view($view = null, $data = [], $mergeData = []) { return new \Illuminate\View\View(); }
    
    /**
     * @param string|null $key
     * @param mixed $default
     * @return array|string|int|bool|null
     */
    function config($key = null, $default = null) { return []; }
    
    /** @return \Illuminate\Log\Logger */
    function logger() { return new \Illuminate\Log\Logger(); }
    
    /** @return string */
    function storage_path($path = '') { return ''; }

    /** @return string */
    function get_core_version() { return '8.0.0'; }

    /** @return void */
    function add_filter($tag, $callback, $priority = 10, $accepted_args = 1) {}

    /** @return \Faker\Generator */
    function fake() { return new \Faker\Generator(); }

    function add_action($tag, $callback, $priority = 10, $accepted_args = 1) {}
}
