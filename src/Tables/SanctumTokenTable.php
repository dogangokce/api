<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Tables;

use Bipanel\Api\Models\PersonalAccessToken;
use Bipanel\Table\Abstracts\TableAbstract;
use Bipanel\Table\Actions\DeleteAction;
use Bipanel\Table\BulkActions\DeleteBulkAction;
use Bipanel\Table\Columns\Column;
use Bipanel\Table\Columns\CreatedAtColumn;
use Bipanel\Table\Columns\DateTimeColumn;
use Bipanel\Table\Columns\IdColumn;
use Bipanel\Table\Columns\NameColumn;
use Bipanel\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

/**
 * @method \Illuminate\Contracts\View\View|\Illuminate\Http\JsonResponse|string renderTable()
 */
class SanctumTokenTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->setView('packages/api::table')
            ->model(PersonalAccessToken::class)
            ->addHeaderAction(CreateHeaderAction::make()->route('api.sanctum-token.create'))
            ->addAction(DeleteAction::make()->route('api.sanctum-token.destroy'))
            ->addColumns([
                IdColumn::make(),
                NameColumn::make(),
                Column::make('abilities')
                    ->label(trans('packages/api::sanctum-token.abilities')),
                DateTimeColumn::make('last_used_at')
                    ->label(trans('packages/api::sanctum-token.last_used_at')),
                CreatedAtColumn::make(),
            ])
            ->addBulkAction(DeleteBulkAction::make())
            ->queryUsing(fn (Builder $query) => $query->select([
                'id',
                'name',
                'abilities',
                'last_used_at',
                'created_at',
            ]));
    }
}
