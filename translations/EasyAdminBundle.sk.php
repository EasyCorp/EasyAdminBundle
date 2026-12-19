<?php

return [
    'page_title' => [
        'dashboard' => 'Úvod',
        'detail' => '%entity_label_singular% <small>(#%entity_short_id%)</small>',
        'edit' => 'Upraviť %entity_label_singular%',
        'index' => '%entity_label_plural%',
        'new' => 'Vytvoriť %entity_label_singular%',
        'exception' => 'Chyba|Chyby',
    ],

    'datagrid' => [
        'hidden_results' => 'Niektoré výsledky nemohli byť zobrazené lebo nemáte potrebné oprávnenie',
        'no_results' => 'Žiadne položky.',
        'sort' => 'Zoradiť',
        'sort_by' => 'Zoradiť podľa',
    ],

    'paginator' => [
        'first' => 'Prvá',
        'previous' => 'Predchádzajúca',
        'next' => 'Ďalšia',
        'last' => 'Posledná',
        'counter' => '<strong>%start%</strong> - <strong>%end%</strong> z <strong>%results%</strong>',
        'results' => '{0} Žiadne výsledky|{1} <strong>1</strong> výsledok|{2,3,4} <strong>%count%</strong> výsledky|[5,Inf] <strong>%count%</strong> výsledkov',
        'label' => 'Stránkovanie',
        'more_pages' => 'Viac stránok',
    ],

    'rating' => [
        'label' => 'Hodnotenie',
        'value' => '%value% z %max%',
    ],

    'breadcrumb' => [
        'label' => 'Navigačná cesta',
        'more_levels' => 'Ďalšie úrovne',
    ],

    'label' => [
        'true' => 'Áno',
        'false' => 'Nie',
        'empty' => 'Prázdne',
        'null' => 'Nulové',
        'loading' => 'Načítava sa',
        'object' => 'PHP Objekt',
        'inaccessible' => 'Neprístupné',
        'inaccessible.explanation' => 'Getter metóda pre toto pole neexistuje alebo nieje verejná (public)',
        'form.empty_value' => 'Prázdne',
    ],

    'field' => [
        'code_editor.view_code' => 'Zobraziť kód',
        'text_editor.view_content' => 'Zobraziť obsah',
    ],

    'steps' => [
        'status.complete' => 'Dokončené',
        'status.current' => 'Aktuálny krok',
        'status.upcoming' => 'Nadchádzajúci',
    ],

    'action' => [
        'entity_actions' => 'Akce',
        'new' => 'Vytvoriť %entity_label_singular%',
        'search' => 'Hľadať',
        'detail' => 'Zobraziť',
        'edit' => 'Editovať',
        'delete' => 'Zmazať',
        'cancel' => 'Zrušiť',
        'index' => 'Späť na zoznam',
        'deselect' => 'Zrušiť označenie',
        'add_new_item' => 'Vložit položku',
        'remove_item' => 'Odstrániť položku',
        'choose_file' => 'Vybrať súbor',
        'close' => 'Zavrieť',
        'download' => 'Stiahnuť',
        'copy' => 'Kopírovať',
        'copied' => 'Skopírované',
        'copy_failed' => 'Kopírovanie zlyhalo',
        'create' => 'Vytvoriť',
        'create_and_add_another' => 'Vytvoriť a pridať ďalšiu',
        'create_and_continue' => 'Vytvoriť a pokračovat',
        'save' => 'Uložit',
        'save_and_continue' => 'Uložit a pokračovat',
        'toggle_dropdown' => 'Prepnúť rozbaľovaciu ponuku',
        'toggle_navigation' => 'Prepnúť navigáciu',
        'show_help' => 'Zobraziť celú nápovedu',
    ],

    'batch_action_modal' => [
        'title' => 'Naozaj chcete zmeniť vybrané položky?',
        'content' => 'Táto akcia sa nedá zvrátiť.',
        'action' => 'Pokračovať',
    ],

    'delete_modal' => [
        'title' => 'Naozaj chcete vymazať túto položku?',
        'content' => 'Táto akcia sa nedá zvrátiť.',
    ],

    'action_confirmation_modal' => [
        'title' => 'Naozaj chcete %action_name%?',
        'action' => 'Potvrdiť',
    ],

    'filter' => [
        'title' => 'Filtre',
        'button.clear' => 'Zrušit',
        'button.apply' => 'Aplikovať',
        'label.is_equal_to' => 'rovná sa',
        'label.is_not_equal_to' => 'nerovná sa',
        'label.is_greater_than' => 'je väčšie ako',
        'label.is_greater_than_or_equal_to' => 'je väčšia ako alebo rovné',
        'label.is_less_than' => 'je menší než',
        'label.is_less_than_or_equal_to' => 'je menšie ako alebo rovné',
        'label.is_between' => 'je medzi',
        'label.contains' => 'obsahuje',
        'label.contains_all' => 'obsahuje všetky',
        'label.not_contains' => 'neobsahuje',
        'label.starts_with' => 'začína na',
        'label.ends_with' => 'končí na',
        'label.exactly' => 'je přesně',
        'label.not_exactly' => 'nie je presne',
        'label.is_same' => 'je rovnaké',
        'label.is_not_same' => 'nie je  rovnaké',
        'label.is_after' => 'je po',
        'label.is_after_or_same' => 'je po alebo rovnaké',
        'label.is_before' => 'je pred',
        'label.is_before_or_same' => 'je pred alebo rovnaké',
    ],

    'form' => [
        'are_you_sure' => 'Neuložili ste zmeny vykonané v tomto formulári.',
        'tab.error_badge_title' => '{1} Jeden neplatný vstup|{2,3,4} %count% neplatné vstupy|[5,Inf] %count% neplatných vstupov',
        'slug.confirm_text' => 'Ak zmeníte slug, môžete poškodiť odkazy na iných stránkach.',
        'slug.lock' => 'Zamknúť slug',
    ],

    'user' => [
        'logged_in_as' => 'Prihlásený ako',
        'unnamed' => 'Nepomenovaný použivateľ',
        'anonymous' => 'Anonymný použivateľ',
        'sign_out' => 'Odhlásiť sa',
        'exit_impersonation' => 'Ukončit impersonáciu',
    ],

    'settings' => [
        'appearance' => [
            'label' => 'Vzhľad',
            'light' => 'Svetlý',
            'dark' => 'Tmavý',
            'auto' => 'Automatický',
        ],
        'locale' => 'Jazyk',
        'label' => 'Nastavenia',
    ],

    'layout' => [
        'collapse' => 'Zbaliť',
        'expand' => 'Rozbaliť',
    ],

    'login_page' => [
        'username' => 'Login',
        'password' => 'Heslo',
        'sign_in' => 'Prihlásiť',
        'forgot_password' => 'Zabudli ste heslo?',
        'remember_me' => 'Pamätaj si ma',
    ],

    'exception' => [
        'entity_not_found' => 'Táto položka sa nenašla.',
        'entity_remove' => 'Táto položka nemôže byť zmazaná, lebo na nej závisia ostatné položky.',
        'forbidden_action' => 'Požadovaná akcia nemôže byť vykonaná na tejto položke.',
        'insufficient_entity_permission' => 'Nemáte dostatočná oprávnenia pre prístup k tejto položke.',
        'general' => 'An error occurred while processing your request.',
        'general_403' => 'You don\'t have permission to perform this action.',
        'general_404' => 'The requested page could not be found.',
        'general_500' => 'An internal error occurred while processing your request.',
    ],

    'file_upload' => [
        'add_file' => 'Pridať súbor',
        'add_files' => 'Pridať súbory',
        'clear_all' => 'Vymazať všetko',
    ],

    'autocomplete' => [
        'no-results-found' => 'Neboli nájdené žiadne položky',
        'no-more-results' => 'Žiadne ďalšie výsledky',
        'loading-more-results' => 'Načítajú sa ďalšie výsledky…',
    ],
];
