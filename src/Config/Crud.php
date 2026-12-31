<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Config;

use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ClickTrigger;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\SearchMode;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\SortOrder;
use EasyCorp\Bundle\EasyAdminBundle\Dto\CrudDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterConfigDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\PaginatorDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\CurrencyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\BadgeVariant;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Intl\Currencies;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class Crud
{
    public const PAGE_DETAIL = 'detail';
    public const PAGE_EDIT = 'edit';
    public const PAGE_INDEX = 'index';
    public const PAGE_NEW = 'new';
    public const ACTION_NAMES = [
        'autocomplete', // Internal action
        Action::BATCH_DELETE,
        Action::DELETE,
        Action::DETAIL,
        Action::EDIT,
        Action::INDEX,
        Action::NEW,
    ];
    public const LAYOUT_CONTENT_DEFAULT = 'normal';
    public const LAYOUT_CONTENT_FULL = 'full';
    public const LAYOUT_SIDEBAR_DEFAULT = 'normal';
    public const LAYOUT_SIDEBAR_COMPACT = 'compact';

    private int $paginatorPageSize = 20;
    private int $paginatorRangeSize = 3;
    private bool $paginatorFetchJoinCollection = true;
    private ?bool $paginatorUseOutputWalkers = null;

    private function __construct(
        private readonly CrudDto $dto,
    ) {
    }

    public static function new(): self
    {
        $dto = new CrudDto();

        return new self($dto);
    }

    /**
     * @param TranslatableInterface|string|callable $label The callable signature is: fn ($entityInstance, $pageName): string
     */
    public function setEntityLabelInSingular(TranslatableInterface|string|callable $label): self
    {
        $this->dto->setEntityLabelInSingular($label);

        return $this;
    }

    /**
     * @param TranslatableInterface|string|callable $label The callable signature is: fn ($entityInstance, $pageName): string
     */
    public function setEntityLabelInPlural(TranslatableInterface|string|callable $label): self
    {
        $this->dto->setEntityLabelInPlural($label);

        return $this;
    }

    /**
     * @param TranslatableInterface|string|callable $title The callable signature is: fn ($entityInstance): string
     */
    public function setPageTitle(string $pageName, TranslatableInterface|string|callable $title): self
    {
        if (!\in_array($pageName, $this->getValidPageNames(), true)) {
            throw new \InvalidArgumentException(sprintf('The first argument of the "%s()" method must be one of these valid page names: %s ("%s" given).', __METHOD__, implode(', ', $this->getValidPageNames()), $pageName));
        }

        $this->dto->setCustomPageTitle($pageName, $title);

        return $this;
    }

    public function setHelp(string $pageName, TranslatableInterface|string $helpMessage): self
    {
        if (!\in_array($pageName, $this->getValidPageNames(), true)) {
            throw new \InvalidArgumentException(sprintf('The first argument of the "%s()" method must be one of these valid page names: %s ("%s" given).', __METHOD__, implode(', ', $this->getValidPageNames()), $pageName));
        }

        $this->dto->setHelpMessage($pageName, $helpMessage);

        return $this;
    }

    /**
     * @param string $formatOrPattern A format name ('short', 'medium', 'long', 'full') or a valid ICU Datetime Pattern (see https://unicode-org.github.io/icu/userguide/format_parse/datetime/)
     */
    public function setDateFormat(string $formatOrPattern): self
    {
        if (DateTimeField::FORMAT_NONE === $formatOrPattern || '' === trim($formatOrPattern)) {
            $validDateFormatsWithoutNone = array_filter(
                DateTimeField::VALID_DATE_FORMATS,
                static fn (string $format): bool => DateTimeField::FORMAT_NONE !== $format
            );

            throw new \InvalidArgumentException(sprintf('The first argument of the "%s()" method cannot be "%s" or an empty string. Use either the special date formats (%s) or a datetime Intl pattern.', __METHOD__, DateTimeField::FORMAT_NONE, implode(', ', $validDateFormatsWithoutNone)));
        }

        $this->dto->setDatePattern($formatOrPattern);

        return $this;
    }

    /**
     * @param string $formatOrPattern A format name ('short', 'medium', 'long', 'full') or a valid ICU Datetime Pattern (see https://unicode-org.github.io/icu/userguide/format_parse/datetime/)
     */
    public function setTimeFormat(string $formatOrPattern): self
    {
        if (DateTimeField::FORMAT_NONE === $formatOrPattern || '' === trim($formatOrPattern)) {
            $validTimeFormatsWithoutNone = array_filter(
                DateTimeField::VALID_DATE_FORMATS,
                static fn (string $format): bool => DateTimeField::FORMAT_NONE !== $format
            );

            throw new \InvalidArgumentException(sprintf('The first argument of the "%s()" method cannot be "%s" or an empty string. Use either the special time formats (%s) or a datetime Intl pattern.', __METHOD__, DateTimeField::FORMAT_NONE, implode(', ', $validTimeFormatsWithoutNone)));
        }

        $this->dto->setTimePattern($formatOrPattern);

        return $this;
    }

    /**
     * @param string $dateFormatOrPattern A format name ('none', 'short', 'medium', 'long', 'full') or a valid ICU Datetime Pattern (see https://unicode-org.github.io/icu/userguide/format_parse/datetime/)
     * @param string $timeFormat          A format name ('none', 'short', 'medium', 'long', 'full')
     */
    public function setDateTimeFormat(string $dateFormatOrPattern, string $timeFormat = DateTimeField::FORMAT_NONE): self
    {
        if ('' === trim($dateFormatOrPattern)) {
            throw new \InvalidArgumentException(sprintf('The first argument of the "%s()" method cannot be an empty string. Use either a date format (%s) or a datetime Intl pattern.', __METHOD__, implode(', ', DateTimeField::VALID_DATE_FORMATS)));
        }

        $datePatternIsEmpty = DateTimeField::FORMAT_NONE === $dateFormatOrPattern;
        $timePatternIsEmpty = DateTimeField::FORMAT_NONE === $timeFormat || '' === trim($timeFormat);
        if ($datePatternIsEmpty && $timePatternIsEmpty) {
            throw new \InvalidArgumentException(sprintf('The values of the arguments of "%s()" cannot be "%s" or an empty string at the same time. Change any of them (or both).', __METHOD__, DateTimeField::FORMAT_NONE));
        }

        // when date format/pattern is none and time format is a pattern,
        // silently turn them into a datetime pattern
        if (DateTimeField::FORMAT_NONE === $dateFormatOrPattern && !\in_array($timeFormat, DateTimeField::VALID_DATE_FORMATS, true)) {
            $dateFormatOrPattern = $timeFormat;
            $timeFormat = DateTimeField::FORMAT_NONE;
        }

        $isDatePattern = !\in_array($dateFormatOrPattern, DateTimeField::VALID_DATE_FORMATS, true);

        if ($isDatePattern && DateTimeField::FORMAT_NONE !== $timeFormat) {
            throw new \InvalidArgumentException(sprintf('When the first argument of "%s()" is a datetime pattern, you cannot set the time format in the second argument (define the time format inside the datetime pattern).', __METHOD__));
        }

        if (!$isDatePattern && !\in_array($timeFormat, DateTimeField::VALID_DATE_FORMATS, true)) {
            throw new \InvalidArgumentException(sprintf('When using a predefined format for the date, the time format must also be a predefined format (one of the following: %s) but "%s" was given.', implode(', ', DateTimeField::VALID_DATE_FORMATS), $timeFormat));
        }

        $this->dto->setDateTimePattern($dateFormatOrPattern, $timeFormat);

        return $this;
    }

    public function setDateIntervalFormat(string $format): self
    {
        $this->dto->setDateIntervalFormat($format);

        return $this;
    }

    public function setTimezone(string $timezoneId): self
    {
        if (!\in_array($timezoneId, timezone_identifiers_list(), true)) {
            throw new \InvalidArgumentException(sprintf('The "%s" timezone is not a valid PHP timezone ID. Use any of the values listed at https://www.php.net/manual/en/timezones.php', $timezoneId));
        }

        $this->dto->setTimezone($timezoneId);

        return $this;
    }

    public function setNumberFormat(string $format): self
    {
        $this->dto->setNumberFormat($format);

        return $this;
    }

    public function setThousandsSeparator(string $separator): self
    {
        $this->dto->setThousandsSeparator($separator);

        return $this;
    }

    public function setDecimalSeparator(string $separator): self
    {
        $this->dto->setDecimalSeparator($separator);

        return $this;
    }

    /**
     * The default currency of the money fields that don't define their own currency.
     *
     * @param string $currencyCode An ISO 4217 currency code known to ICU (e.g. 'EUR')
     */
    public function setCurrency(string $currencyCode): self
    {
        if (CurrencyField::CURRENCY_NONE !== $currencyCode && !Currencies::exists($currencyCode)) {
            throw new \InvalidArgumentException(sprintf('The argument of the "%s()" method must be a valid currency code according to ICU data ("%s" given).', __METHOD__, $currencyCode));
        }

        $this->dto->setCurrency($currencyCode);

        return $this;
    }

    /**
     * @param array<string, 'ASC'|'DESC'> $sortFieldsAndOrder ['fieldName' => 'ASC|DESC', ...]
     */
    public function setDefaultSort(array $sortFieldsAndOrder): self
    {
        $sortFieldsAndOrder = array_map(strtoupper(...), $sortFieldsAndOrder);
        foreach ($sortFieldsAndOrder as $sortField => $sortOrder) {
            if (!\in_array($sortOrder, [SortOrder::ASC, SortOrder::DESC], true)) {
                throw new \InvalidArgumentException(sprintf('The sort order can be only "%s" or "%s", "%s" given.', SortOrder::ASC, SortOrder::DESC, $sortOrder));
            }

            if (!\is_string($sortField)) {
                throw new \InvalidArgumentException(sprintf('The keys of the array that defines the default sort must be strings with the field names, but the given "%s" value is a "%s".', $sortField, \gettype($sortField)));
            }
        }

        $this->dto->setDefaultSort($sortFieldsAndOrder);

        return $this;
    }

    /**
     * @param array<string>|null $fieldNames
     */
    public function setSearchFields(?array $fieldNames): self
    {
        $this->dto->setSearchFields($fieldNames);

        return $this;
    }

    public function setSearchMode(string $searchMode): self
    {
        if (!\in_array($searchMode, [SearchMode::ANY_TERMS, SearchMode::ALL_TERMS], true)) {
            throw new \InvalidArgumentException(sprintf('The search mode can be only "%s" or "%s", "%s" given.', SearchMode::ANY_TERMS, SearchMode::ALL_TERMS, $searchMode));
        }

        $this->dto->setSearchMode($searchMode);

        return $this;
    }

    public function setAutofocusSearch(bool $autofocusSearch = true): self
    {
        $this->dto->setAutofocusSearch($autofocusSearch);

        return $this;
    }

    public function showEntityActionsInlined(bool $showInlined = true): self
    {
        $this->dto->setShowEntityActionsAsDropdown(!$showInlined);

        return $this;
    }

    public function autocomplete(bool $enable = true, ?callable $callback = null, ?string $template = null, bool $renderAsHtml = false): self
    {
        if (!$enable) {
            return $this;
        }

        if (null !== $callback) {
            $this->dto->setAutocompleteCallback($callback);
        }

        if (null !== $template) {
            $this->dto->setAutocompleteTemplate($template);
        }

        $this->dto->setAutocompleteRenderAsHtml($renderAsHtml);

        return $this;
    }

    /**
     * @deprecated since EasyAdmin 5.13.0, it has no effect; use the configureFilters() method of the dashboard or CRUD controller instead
     */
    public function setFilters(?FilterConfigDto $filters): self
    {
        @trigger_deprecation('easycorp/easyadmin-bundle', '5.13.0', 'The "%s()" method is deprecated and it will be removed in EasyAdmin 6.0. It has no effect; define the filters in the "configureFilters()" method of your dashboard or CRUD controller instead.', __METHOD__);

        // 'null' means "no filters", which is represented by an empty filter config
        // (CrudDto::setFiltersConfig() doesn't accept null values)
        $this->dto->setFiltersConfig($filters ?? new FilterConfigDto());

        return $this;
    }

    public function setPaginatorPageSize(int $maxResultsPerPage): self
    {
        if ($maxResultsPerPage < 1) {
            throw new \InvalidArgumentException('The minimum value of paginator page size is 1.');
        }

        $this->paginatorPageSize = $maxResultsPerPage;

        return $this;
    }

    public function setPaginatorRangeSize(int $maxPagesOnEachSide): self
    {
        if ($maxPagesOnEachSide < 0) {
            throw new \InvalidArgumentException('The minimum value of paginator range size is 0.');
        }

        $this->paginatorRangeSize = $maxPagesOnEachSide;

        return $this;
    }

    public function setPaginatorFetchJoinCollection(bool $fetchJoinCollection): self
    {
        $this->paginatorFetchJoinCollection = $fetchJoinCollection;

        return $this;
    }

    public function setPaginatorUseOutputWalkers(bool $useOutputWalkers): self
    {
        $this->paginatorUseOutputWalkers = $useOutputWalkers;

        return $this;
    }

    public function overrideTemplate(string $templateName, string $templatePath): self
    {
        $this->dto->overrideTemplate($templateName, $templatePath);

        return $this;
    }

    /**
     * Format: ['templateName' => 'templatePath', ...].
     *
     * @param array<string, string> $templateNamesAndPaths
     */
    public function overrideTemplates(array $templateNamesAndPaths): self
    {
        foreach ($templateNamesAndPaths as $templateName => $templatePath) {
            $this->overrideTemplate($templateName, $templatePath);
        }

        return $this;
    }

    public function addFormTheme(string $themePath): self
    {
        $this->dto->addFormTheme($themePath);

        return $this;
    }

    /**
     * @param array<string> $themePaths
     */
    public function setFormThemes(array $themePaths): self
    {
        foreach ($themePaths as $path) {
            if (!\is_string($path)) {
                throw new \InvalidArgumentException(sprintf('All form theme paths passed to the "%s" method must be strings, but at least one of those values is of type "%s".', __METHOD__, \gettype($path)));
            }
        }

        $this->dto->setFormThemes($themePaths);

        return $this;
    }

    /**
     * @param array<string, mixed>      $newFormOptions
     * @param array<string, mixed>|null $editFormOptions
     *
     * @return $this
     */
    public function setFormOptions(array $newFormOptions, ?array $editFormOptions = null): self
    {
        $this->dto->setNewFormOptions(KeyValueStore::new($newFormOptions));
        $this->dto->setEditFormOptions(KeyValueStore::new($editFormOptions ?? $newFormOptions));

        return $this;
    }

    public function setEntityPermission(string|Expression $permission): self
    {
        $this->dto->setEntityPermission($permission);

        return $this;
    }

    public function renderContentMaximized(bool $maximized = true): self
    {
        $this->dto->setContentWidth($maximized ? self::LAYOUT_CONTENT_FULL : self::LAYOUT_CONTENT_DEFAULT);

        return $this;
    }

    public function renderSidebarMinimized(bool $minimized = true): self
    {
        $this->dto->setSidebarWidth($minimized ? self::LAYOUT_SIDEBAR_COMPACT : self::LAYOUT_SIDEBAR_DEFAULT);

        return $this;
    }

    public function hideNullValues(bool $hide = true): self
    {
        $this->dto->hideNullValues($hide);

        return $this;
    }

    /**
     * By default, batch actions show a confirmation modal before execution.
     * Set to false to execute batch actions immediately without confirmation.
     * Set to a string (or TranslatableInterface) to show a custom confirmation message.
     * The message can use placeholders: %action_name% and %num_items%.
     */
    public function askConfirmationOnBatchActions(bool|string|TranslatableInterface $askConfirmation = true): self
    {
        $this->dto->setAskConfirmationOnBatchActions($askConfirmation);

        return $this;
    }

    /**
     * Sets the action to execute when clicking on a row in the index page.
     * Pass a string for a single action, an array for a fallback chain (first available wins),
     * or null to disable. By default, it tries [Action::EDIT, Action::DETAIL].
     * The action will only work if it's enabled for the CRUD and the user has permission.
     *
     * @param string|string[]|null $actionName
     */
    public function setDefaultRowAction(string|array|null $actionName): self
    {
        if (\is_string($actionName) && '' === trim($actionName)) {
            throw new \InvalidArgumentException('The default row action cannot be an empty string. Use null to disable it.');
        }

        if (\is_array($actionName)) {
            foreach ($actionName as $action) {
                if (!\is_string($action) || '' === trim($action)) {
                    throw new \InvalidArgumentException('All actions in the fallback chain must be non-empty strings.');
                }
            }
        }

        $this->dto->setDefaultRowAction($actionName);

        return $this;
    }

    /**
     * Sets the click trigger for the default row action in the index page.
     */
    public function setDefaultRowActionTrigger(string $trigger): self
    {
        if (!\in_array($trigger, [ClickTrigger::SINGLE, ClickTrigger::DOUBLE], true)) {
            throw new \InvalidArgumentException(sprintf('The default row action trigger can be only "%s" or "%s", "%s" given.', ClickTrigger::SINGLE, ClickTrigger::DOUBLE, $trigger));
        }

        $this->dto->setDefaultRowActionTrigger($trigger);

        return $this;
    }

    /**
     * Sets the visual style of all the badges rendered in this CRUD controller
     * (or in all CRUD controllers when calling it from the dashboard).
     * Use one of these values: 'light' (the default), 'solid', 'outline' or 'dot'.
     */
    public function setBadgeVariant(string|BadgeVariant $variant): self
    {
        $this->dto->setComponentDefaults($this->dto->getComponentDefaults()->withBadgeVariant(BadgeVariant::fromStyle($variant)));

        return $this;
    }

    public function getAsDto(): CrudDto
    {
        $this->dto->setPaginator(new PaginatorDto($this->paginatorPageSize, $this->paginatorRangeSize, 1, $this->paginatorFetchJoinCollection, $this->paginatorUseOutputWalkers));

        return $this->dto;
    }

    /**
     * @return array<self::PAGE_*>
     */
    private function getValidPageNames(): array
    {
        return [self::PAGE_DETAIL, self::PAGE_EDIT, self::PAGE_INDEX, self::PAGE_NEW];
    }
}
