// Each shot defines the image file (relative to doc/images/), the URL of the page and what to do there:
//  - crop: the CSS selectors of the elements to show; everything else on the page is hidden
//  - lastElement: shows the whole page, from the top to the bottom of this element
//  - steps: actions to perform before taking the screenshot (e.g. open a menu)
//  - frames: creates an animated image; each frame moves the mouse to an element ({ hover: selector })
//    or clicks on it ({ click: selector }) and is displayed for some time ({ hold: milliseconds })
//  - loopFrames: creates an animated image with that number of images of the CSS animations of the page
//  - width, colorScheme, colors: use them to change the window width (1100), the color scheme
//    ('light') and the max number of colors of the PNG image (256)

const productController = 'src/Controller/Admin/AbstractProductCrudController.php';

// Changes made to the temporary copy of the demo. They fail if the text to replace is not found.
export const patches = [
    // show the default design of EasyAdmin
    {
        file: 'src/Controller/Admin/DashboardController.php',
        search: /\n\s+->setTheme\(Theme::new\(\)[\s\S]*?\n {12}\)/,
        replace: '',
    },
    // show the Welcome Page instead of the dashboard of the demo
    {
        file: 'src/Controller/Admin/DashboardController.php',
        search: /return \$this->render\('admin\/dashboard\.html\.twig', \[[\s\S]*?\n {8}\]\);/,
        replace: 'return parent::index();',
    },
    // show the message about the results hidden because of the lack of permissions
    {
        file: productController,
        search: "if (!$this->isGranted('ROLE_EDITOR')) {\n            $queryBuilder",
        replace: 'if (false) {\n            $queryBuilder',
    },
    // show action groups in the actions of each row
    {
        file: productController,
        search: /->add\(Crud::PAGE_INDEX, \$archiveAction\)\s+->add\(Crud::PAGE_INDEX, \$publishAction\)\s+->add\(Crud::PAGE_INDEX, \$unpublishAction\)/,
        replace: `->add(Crud::PAGE_INDEX, ActionGroup::new('send', 'Send ...', 'mail')
                ->addAction(Action::new('sendEmail', 'Send by Email')->linkToUrl('#'))
                ->addAction(Action::new('sendSlack', 'Send to Slack')->linkToUrl('#'))
                ->addAction(Action::new('sendTelegram', 'Send via Telegram')->linkToUrl('#')))
            ->add(Crud::PAGE_INDEX, $statusActionGroup)`,
    },
    // add tabs to the form of supplies, which already has columns and fieldsets
    {
        file: productController,
        search: "yield FormField::addColumn('col-lg-8');",
        replace: `if (!$this->managesPlants()) {
            yield FormField::addTab('Product', 'package');
        }
        yield FormField::addColumn('col-lg-8');`,
    },
    {
        file: productController,
        search: "yield FormField::addFieldset('product.fieldset.classification', 'folder-tree');",
        replace: `if (!$this->managesPlants()) {
            yield FormField::addTab('Classification', 'folder-tree');
        }
        yield FormField::addFieldset('product.fieldset.classification', 'folder-tree');`,
    },
];

const rowActions = 'tr[data-id="7"] .dropdown-actions';
const formCrop = ['.content-header', '#main'];

function component(file, example, options = {}) {
    const [name, exampleId] = example.split('/');

    return {
        file: `components/${file}.png`,
        url: `/en/admin/_ea_ui_kit/components/${name}`,
        crop: `#${exampleId} .ea-ui-kit-preview-content`,
        ...options,
    };
}

function field(file, property, options = {}) {
    return {
        file: `fields/field-${file}.png`,
        url: '/en/admin/_ea_ui_kit/form_fields',
        crop: `.form-group:has([id^="FormFieldReference_${property}"])`,
        width: 700,
        ...options,
    };
}

export const shots = [
    // README
    ...['light', 'dark'].map((colorScheme) => ({
        file: `easyadmin-screenshot-index-${colorScheme}.webp`,
        url: '/en/admin/plant',
        lastElement: 'table.datagrid tbody tr[data-id]:nth-of-type(11)',
        width: 1440,
        colorScheme,
    })),

    // Dashboards
    {
        file: 'easyadmin-welcome-page.png',
        url: '/en/admin',
        crop: 'article',
        width: 1280,
        // this block displays the full path of the dashboard controller
        steps: (page) =>
            page.locator('pre').evaluate((element) => {
                element.textContent = '/your-project/src/Controller/Admin/DashboardController.php';
            }),
    },

    // Forms
    { file: 'easyadmin-form-tabs.png', url: '/en/admin/customer/1/edit', crop: formCrop },
    { file: 'easyadmin-form-tabs-columns-fieldsets.png', url: '/en/admin/supply/17/edit', crop: formCrop, width: 1280 },
    { file: 'easyadmin-form-columns.png', url: '/en/admin/plant/new', crop: formCrop, width: 1280 },
    { file: 'easyadmin-form-fieldsets.png', url: '/en/admin/supplier/1/edit', crop: formCrop },
    { file: 'easyadmin-form-columns-fieldsets.png', url: '/en/admin/plant/1/edit', crop: formCrop, width: 1280 },
    {
        file: 'easyadmin-form-rows.png',
        url: '/en/admin/customer/1/edit',
        crop: formCrop,
        steps: (page) => page.getByRole('tab', { name: 'Address' }).click(),
    },

    // Actions (the plant #7 is a draft, so the main action of its action group is available)
    {
        file: 'easyadmin-action-group.webp',
        url: '/en/admin/plant/1/edit',
        crop: '.page-actions',
        frames: [
            { click: '.action-group .dropdown-toggle' },
            { hover: '.action-group .dropdown-item:has-text("Archive")' },
            { hover: '.action-group .dropdown-item:has-text("Unpublish")' },
        ],
    },
    {
        file: 'easyadmin-action-group-split-button.webp',
        url: '/en/admin/plant/7/edit',
        crop: '.page-actions',
        frames: [
            { hover: '.action-group [data-action-group-name-main-action]' },
            { click: '.action-group .dropdown-toggle-split' },
            { hover: '.action-group .dropdown-item:has-text("Archive")' },
        ],
    },
    {
        file: 'easyadmin-action-group-entity-dropdown.webp',
        url: '/en/admin/plant',
        crop: `${rowActions}`,
        frames: [
            { click: `${rowActions} > .dropdown-toggle` },
            { hover: `${rowActions} .dropdown-item:has-text("Edit")`, hold: 400 },
            { hover: `${rowActions} .dropdown-item:has-text("Show")`, hold: 400 },
            { click: `${rowActions} .dropdown-item:has-text("Send ...")` },
            { hover: `${rowActions} .dropdown-item:has-text("Send to Slack")` },
            { click: `${rowActions} .dropdown-toggle-split` },
            { hover: `${rowActions} .dropdown-item:has-text("Archive")` },
        ],
    },
    ...['light', 'dark'].map((colorScheme) => ({
        ...component('button', 'button/colors'),
        file: `easyadmin-buttons-${colorScheme}-mode.png`,
        colorScheme,
    })),

    // Security
    {
        file: 'easyadmin-list-hidden-results.png',
        url: '/en/admin',
        crop: [3, 2, 1].map((position) => `table.datagrid tbody tr:nth-last-child(${position})`),
        width: 1280,
        // the demo logs in visitors as admins
        steps: (page) => page.goto(new URL('/en/admin/supply?_switch_user=reader@example.com', page.url()).href),
    },

    // Fields
    field('array', 'array'),
    {
        ...field('association', ''),
        url: '/en/admin/order/1/edit',
        crop: '.form-group:has([id^="Order_customer"])',
    },
    field('avatar', 'avatar'),
    field('boolean', 'boolean'),
    field('choice-autocomplete', 'choiceAutocomplete', {
        steps: (page) => page.locator('#FormFieldReference_choiceAutocomplete + .ts-wrapper').click(),
    }),
    field('choice-checkbox', 'choiceExpandedMultiple'),
    field('choice-radiobutton', 'choiceExpanded_'),
    field('codeeditor', 'codeEditor'),
    field('collection-simple', 'collection'),
    field('collection-simple-expanded', 'collection', {
        steps: (page) => page.locator('.field-collection .accordion-button').first().click(),
    }),
    {
        ...field('collection-complex-expanded', ''),
        url: '/en/admin/order/1/edit',
        crop: '.form-group.field-collection',
    },
    field('color', 'color'),
    field('country', 'country'),
    field('currency', 'currency'),
    field('date', 'date-', { crop: '.form-group.field-date' }),
    field('datetime', 'dateTime'),
    field('email', 'email'),
    field('file', 'file'),
    field('id', 'id'),
    field('image', 'image'),
    field('integer', 'integer'),
    field('language', 'language'),
    field('locale', 'locale'),
    field('money', 'money'),
    field('number', 'number'),
    field('percent', 'percent'),
    field('slug', 'slug'),
    field('telephone', 'telephone'),
    field('text', 'text', { crop: '.form-group.field-text' }),
    field('textarea', 'textarea'),
    field('texteditor', 'textEditor'),
    field('time', 'time', { crop: '.form-group.field-time' }),
    field('timezone', 'timezone'),
    field('url', 'url'),

    // Twig Components: one example of each component (or two in the most complex ones)
    component('action-menu', 'action_menu/basic', {
        steps: (page) => page.locator('#basic .dropdown-toggle').click(),
    }),
    component('alert', 'alert/dismissible'),
    component('avatar', 'avatar/sizes'),
    component('badge', 'badge/colors'),
    component('breadcrumb', 'breadcrumb/basic'),
    component('button-group', 'button_group/basic'),
    component('checkbox', 'checkbox/basic'),
    component('code', 'code/basic'),
    component('code-block', 'code_block/language'),
    component('copy-button', 'copy_button/label'),
    component('description-list', 'description_list/basic'),
    component('field', 'field/required_and_error'),
    component('flag', 'flag/basic'),
    component('icon', 'icon/sizes'),
    component('input', 'input/basic'),
    component('kbd', 'kbd/basic'),
    component('list', 'list/basic'),
    component('modal', 'modal/confirmation', {
        crop: '#ui-kit-delete-modal .modal-content',
        steps: (page) => page.locator('[data-bs-target="#ui-kit-delete-modal"]').click(),
    }),
    component('native-select', 'native_select/basic'),
    component('page-header', 'page_header/description_and_actions'),
    component('page-header-complex', 'page_header/media_and_metadata'),
    component('pagination', 'pagination/basic'),
    component('radio', 'radio/basic'),
    component('rating', 'rating/scores'),
    component('separator', 'separator/label'),
    component('sidebar', 'sidebar/submenus'),
    component('slider', 'slider/label'),
    // 24 is a multiple of the 8 steps of some spinners, so every step takes the same time
    { ...component('spinner', 'spinner/variants'), file: 'components/spinner.webp', loopFrames: 24 },
    component('stack', 'stack/horizontal'),
    component('steps', 'steps/basic'),
    component('switch', 'switch/label'),
    component('tabs', 'tabs/icons_and_errors'),
    component('textarea', 'textarea/basic'),
    component('timeline', 'timeline/rich_content'),
    component('toggle-group', 'toggle_group/basic'),
];
