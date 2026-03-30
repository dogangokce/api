<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Controllers;

use Bipanel\Api\Forms\SanctumTokenForm;
use Bipanel\Api\Http\Requests\StoreSanctumTokenRequest;
use Bipanel\Api\Models\PersonalAccessToken;
use Bipanel\Api\Tables\SanctumTokenTable;
use Bipanel\Base\Http\Actions\DeleteResourceAction;
use Bipanel\Base\Http\Controllers\BaseController;
use Bipanel\Base\Http\Responses\BaseHttpResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class SanctumTokenController extends BaseController
{
    public function __construct()
    {
        $this->breadcrumb()
            ->add(trans('bipanel/setting::setting.title'), route('settings.index'))
            ->add(trans('packages/api::api.settings'), route('api.settings'));
    }

    /**
     * @param SanctumTokenTable $sanctumTokenTable
     * @return JsonResponse|View|string
     */
    public function index(SanctumTokenTable $sanctumTokenTable): JsonResponse|View|string
    {
        $this->pageTitle(trans('packages/api::sanctum-token.name'));

        /** @var JsonResponse|View|string $result */
        $result = $sanctumTokenTable->renderTable();

        return $result;
    }

    /**
     * @return JsonResponse|View|string
     */
    public function create(): JsonResponse|View|string
    {
        $this->pageTitle(trans('packages/api::sanctum-token.create'));

        /** @var SanctumTokenForm $form */
        $form = SanctumTokenForm::create();

        /** @var JsonResponse|View|string $result */
        $result = $form->renderForm();

        return $result;
    }

    public function store(StoreSanctumTokenRequest $request): BaseHttpResponse
    {
        $accessToken = $request->user()->createToken($request->input('name'));

        session()->flash('plainTextToken', $accessToken->plainTextToken);

        return $this
            ->httpResponse()
            ->setNextUrl(route('api.settings'))
            ->withCreatedSuccessMessage();
    }

    /**
     * @param PersonalAccessToken $sanctumToken
     * @return DeleteResourceAction
     */
    public function destroy(PersonalAccessToken $sanctumToken): DeleteResourceAction
    {
        /** @noinspection PhpUndefinedMethodInspection */
        /** @var DeleteResourceAction $action */
        $action = DeleteResourceAction::make($sanctumToken); /** @phpstan-ignore-line */

        return $action;
    }
}
