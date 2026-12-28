<?php

namespace App\Filament\Components\Actions;

use App\Enums\TablerIcon;
use App\Models\Traits\HasIcon;
use App\Services\Helpers\IconFetcher;
use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class UploadIcon extends Action
{
    /** @var string[] */
    protected ?array $iconFormats = null;

    public static function getDefaultName(): ?string
    {
        return 'upload_icon';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->hiddenLabel();

        $this->tooltip(trans('admin/egg.import.import_icon'));

        $this->icon(TablerIcon::PhotoUp);

        $this->modal();

        $this->modalHeading('');

        $this->modalSubmitActionLabel(trans('admin/egg.import.import_icon'));

        $this->schema([
            Tabs::make()
                ->contained(false)
                ->tabs([
                    Tab::make(trans('admin/egg.import.url'))
                        ->schema([
                            TextInput::make('icon_url')
                                ->label(trans('admin/egg.import.icon_url'))
                                ->reactive()
                                ->autocomplete(false)
                                ->debounce(500)
                                ->afterStateUpdated(function ($state, Set $set, IconFetcher $fetcher) {
                                    if (!$state) {
                                        $set('icon_url_error', null);

                                        return;
                                    }

                                    try {
                                        $fetcher->validateUrl($state);

                                        $set('icon_url_error', null);
                                    } catch (Exception $exception) {
                                        $set('icon_url_error', $exception->getMessage());
                                    }
                                }),
                            TextEntry::make('icon_url_error')
                                ->hiddenLabel()
                                ->visible(fn (Get $get) => $get('icon_url_error') !== null)
                                ->afterStateHydrated(fn (Get $get) => $get('icon_url_error')),
                            Image::make(fn (Get $get) => $get('icon_url'), '')
                                ->imageSize(150)
                                ->visible(fn (Get $get) => $get('icon_url') && !$get('icon_url_error'))
                                ->alignCenter(),
                        ]),
                    Tab::make(trans('admin/egg.import.file'))
                        ->schema([
                            FileUpload::make('icon')
                                ->hiddenLabel()
                                ->previewable()
                                ->openable(false)
                                ->downloadable(false)
                                ->maxSize(256)
                                ->maxFiles(1)
                                ->columnSpanFull()
                                ->alignCenter()
                                ->imageEditor()
                                ->image()
                                ->acceptedFileTypes(fn () => $this->getIconFormats())
                                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file, $record) => $record->writeIcon($file->getClientOriginalExtension(), $file->getContent())),
                        ]),
                ]),
        ]);

        $this->action(function (array $data, $record, IconFetcher $fetcher) {
            if (!empty($data['icon_url'])) {
                $icon = $fetcher->fromUrl($data['icon_url'], $this->getIconFormats());

                $record->writeIcon($icon['extension'], $icon['content']);

                Notification::make()
                    ->title(trans('admin/egg.import.icon_updated'))
                    ->success()
                    ->send();
            } elseif (!empty($data['icon'])) {
                Notification::make()
                    ->title(trans('admin/egg.import.icon_updated'))
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title(trans('admin/egg.import.no_icon'))
                    ->warning()
                    ->send();
            }
        });
    }

    /** @param string[] $iconFormats */
    public function iconFormats(?array $iconFormats): static
    {
        $this->iconFormats = $iconFormats;

        return $this;
    }

    /** @return string[] */
    public function getIconFormats(): array
    {
        return $this->iconFormats ?? array_values(HasIcon::$iconFormats);
    }
}
