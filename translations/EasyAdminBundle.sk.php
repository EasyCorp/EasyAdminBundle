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
        'hidden_results' => 'Niektoré výsledky nemohli byť zobrazené, lebo nemáte potrebné oprávnenie',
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
        'object' => 'PHP objekt',
        'inaccessible' => 'Neprístupné',
        'inaccessible.explanation' => 'Getter metóda pre toto pole neexistuje alebo nie je verejná (public)',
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
        'entity_actions' => 'Akcie',
        'new' => 'Vytvoriť %entity_label_singular%',
        'search' => 'Hľadať',
        'detail' => 'Zobraziť',
        'edit' => 'Editovať',
        'delete' => 'Zmazať',
        'cancel' => 'Zrušiť',
        'index' => 'Späť na zoznam',
        'deselect' => 'Zrušiť označenie',
        'add_new_item' => 'Vložiť položku',
        'remove_item' => 'Odstrániť položku',
        'choose_file' => 'Vybrať súbor',
        'close' => 'Zavrieť',
        'download' => 'Stiahnuť',
        'copy' => 'Kopírovať',
        'copied' => 'Skopírované',
        'copy_failed' => 'Kopírovanie zlyhalo',
        'create' => 'Vytvoriť',
        'create_and_add_another' => 'Vytvoriť a pridať ďalšiu',
        'create_and_continue' => 'Vytvoriť a pokračovať',
        'save' => 'Uložiť',
        'save_and_continue' => 'Uložiť a pokračovať',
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
        'button.clear' => 'Zrušiť',
        'button.apply' => 'Aplikovať',
        'label.is_equal_to' => 'rovná sa',
        'label.is_not_equal_to' => 'nerovná sa',
        'label.is_greater_than' => 'je väčšie ako',
        'label.is_greater_than_or_equal_to' => 'je väčšie alebo rovné',
        'label.is_less_than' => 'je menšie ako',
        'label.is_less_than_or_equal_to' => 'je menšie alebo rovné',
        'label.is_between' => 'je medzi',
        'label.contains' => 'obsahuje',
        'label.contains_all' => 'obsahuje všetky',
        'label.not_contains' => 'neobsahuje',
        'label.starts_with' => 'začína na',
        'label.ends_with' => 'končí na',
        'label.exactly' => 'je presne',
        'label.not_exactly' => 'nie je presne',
        'label.is_same' => 'je rovnaké',
        'label.is_not_same' => 'nie je rovnaké',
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
        'unnamed' => 'Nepomenovaný používateľ',
        'anonymous' => 'Anonymný používateľ',
        'sign_out' => 'Odhlásiť sa',
        'exit_impersonation' => 'Ukončiť impersonáciu',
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
        'remember_me' => 'Zapamätať si ma',
    ],

    'exception' => [
        'entity_not_found' => 'Táto položka sa nenašla.',
        'entity_remove' => 'Táto položka nemôže byť zmazaná, lebo od nej závisia iné položky.',
        'forbidden_action' => 'Požadovaná akcia nemôže byť vykonaná na tejto položke.',
        'insufficient_entity_permission' => 'Nemáte dostatočné oprávnenia pre prístup k tejto položke.',
        'general' => 'Pri spracovaní požiadavky nastala chyba.',
        'general_403' => 'Na vykonanie tejto akcie nemáte oprávnenie.',
        'general_404' => 'Požadovaná stránka sa nenašla.',
        'general_500' => 'Pri spracovaní požiadavky nastala interná chyba.',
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
