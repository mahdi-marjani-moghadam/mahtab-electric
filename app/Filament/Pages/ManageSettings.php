<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\Page as HomePage;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';

    protected static ?string $title = 'تنظیمات سایت';

    protected static ?string $navigationLabel = 'تنظیمات سایت';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $values = Setting::allValues();

        $links = json_decode((string) ($values['home_category_links'] ?? ''), true);

        if (! is_array($links)) {
            $links = Category::navigationRoots()
                ->filter(fn (Category $category): bool => $category->products_count > 0)
                ->pluck('slug')
                ->all();
        }

        $values['home_category_links'] = array_map(
            fn (string $slug): array => ['slug' => $slug],
            $links,
        );

        if (! filled($values['home_intro_title'] ?? null)) {
            $homeBody = (string) HomePage::published()->where('slug', 'home')->value('body');
            $values['home_intro_title'] = preg_match('/<h1[^>]*>(.*?)<\/h1>/isu', $homeBody, $matches)
                ? trim(strip_tags($matches[1]))
                : 'خرید لوازم برق صنعتی از الکترومهتاب';
        }

        $footerLinks = json_decode((string) ($values['footer_quick_links'] ?? ''), true);

        $values['footer_quick_links'] = is_array($footerLinks) ? $footerLinks : Setting::footerQuickLinks();

        $this->form->fill($values);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات پایه')
                    ->columns(2)
                    ->schema([
                        TextInput::make('site_name')->label('نام سایت')->required(),
                        TextInput::make('site_description')->label('توضیح کوتاه سایت'),
                        TextInput::make('phone')->label('تلفن ثابت'),
                        TextInput::make('mobile')->label('موبایل'),
                        TextInput::make('email')->label('ایمیل')->email(),
                        TextInput::make('fax')->label('فکس'),
                        Textarea::make('address')->label('آدرس')->rows(2)->columnSpanFull(),
                    ]),
                Section::make('صفحه اصلی')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('home_intro_title')
                            ->label('عنوان معرفی صفحه اصلی')
                            ->helperText('متنی که در بخش معرفی صفحه اصلی نمایش داده می‌شود.')
                            ->columnSpanFull(),
                        Repeater::make('home_category_links')
                            ->label('لینک‌های بخش دسته‌بندی محصولات')
                            ->helperText('برای حذف یا اضافه‌کردن هر دسته‌بندی، ردیف آن را حذف یا اضافه کنید. ترتیب کارت‌ها با کشیدن ردیف‌ها تغییر می‌کند.')
                            ->schema([
                                Select::make('slug')
                                    ->label('دسته‌بندی')
                                    ->options(fn (): array => Category::query()->orderBy('title')->pluck('title', 'slug')->all())
                                    ->searchable()
                                    ->required(),
                            ])
                            ->reorderable()
                            ->addActionLabel('افزودن لینک دسته‌بندی')
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),
                Section::make('فوتر')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('footer_quick_links')
                            ->label('لینک‌های دسترسی سریع فوتر')
                            ->helperText('عنوان و آدرس هر لینک را وارد کنید؛ آدرس می‌تواند مسیر کامل یا مسیر داخلی مثل /فروشگاه/ باشد. ترتیب با کشیدن ردیف‌ها تغییر می‌کند.')
                            ->schema([
                                TextInput::make('label')->label('عنوان')->required(),
                                TextInput::make('url')->label('آدرس')->required(),
                            ])
                            ->reorderable()
                            ->addActionLabel('افزودن لینک')
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('ذخیره تنظیمات')
                                ->submit('save'),
                        ])->key('form-actions'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $links = collect($state['home_category_links'] ?? [])
            ->pluck('slug')
            ->filter()
            ->values()
            ->all();

        $state['home_category_links'] = json_encode($links, JSON_UNESCAPED_UNICODE);

        $quickLinks = collect($state['footer_quick_links'] ?? [])
            ->filter(fn ($link): bool => filled($link['label'] ?? null) && filled($link['url'] ?? null))
            ->map(fn ($link): array => ['label' => (string) $link['label'], 'url' => (string) $link['url']])
            ->values()
            ->all();

        $state['footer_quick_links'] = json_encode($quickLinks, JSON_UNESCAPED_UNICODE);

        foreach ($state as $key => $value) {
            Setting::set((string) $key, $value === null ? null : (string) $value);
        }

        Notification::make()
            ->title('تنظیمات با موفقیت ذخیره شد')
            ->success()
            ->send();
    }
}
