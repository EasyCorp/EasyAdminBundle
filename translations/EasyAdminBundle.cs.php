<?php

return [
    'page_title' => [
        'dashboard' => 'Úvod',
        'detail' => '%entity_label_singular% <small>(#%entity_short_id%)</small>',
        'edit' => 'Editovat %entity_label_singular%',
        'index' => '%entity_label_plural%',
        'new' => 'Vytvořit %entity_label_singular%',
        'exception' => 'Chyba|Chyby',
    ],

    'datagrid' => [
        'hidden_results' => 'Některé položky nemohly být zobrazeny neboť nemáte patřičná oprávnění',
        'no_results' => 'Žádné položky.',
        'sort' => 'Seřadit',
        'sort_by' => 'Seřadit podle',
    ],

    'paginator' => [
        'first' => 'První',
        'previous' => 'Předchozí',
        'next' => 'Další',
        'last' => 'Poslední',
        'counter' => '<strong>%start%</strong> - <strong>%end%</strong> z <strong>%results%</strong>',
        'results' => '{0} Žádná položka|{1} <strong>1</strong> položka|{2,3,4} <strong>%count%</strong> položky|[5,Inf] <strong>%count%</strong> položek',
        'label' => 'Stránkování',
        'more_pages' => 'Více stránek',
    ],

    'rating' => [
        'label' => 'Hodnocení',
        'value' => '%value% z %max%',
    ],

    'breadcrumb' => [
        'label' => 'Drobečková navigace',
        'more_levels' => 'Další úrovně',
    ],

    'label' => [
        'true' => 'Ano',
        'false' => 'Ne',
        'empty' => 'Prázdné',
        'null' => 'Nulové',
        'loading' => 'Načítání',
        'object' => 'PHP objekt',
        'inaccessible' => 'Nepřístupné',
        'inaccessible.explanation' => 'Getter metoda pro toto pole neexistuje nebo není veřejná',
        'form.empty_value' => 'Prázdné',
    ],

    'field' => [
        'code_editor.view_code' => 'Zobrazit kód',
        'text_editor.view_content' => 'Zobrazit obsah',
    ],

    'steps' => [
        'status.complete' => 'Dokončeno',
        'status.current' => 'Aktuální krok',
        'status.upcoming' => 'Nadcházející',
    ],

    'action' => [
        'entity_actions' => 'Akce',
        'new' => 'Vytvořit %entity_label_singular%',
        'search' => 'Hledat',
        'detail' => 'Zobrazit',
        'edit' => 'Upravit',
        'delete' => 'Smazat',
        'cancel' => 'Zrušit',
        'index' => 'Zpět na výpis',
        'deselect' => 'Zrušit označení',
        'add_new_item' => 'Vložit položku',
        'remove_item' => 'Odstranit položku',
        'choose_file' => 'Vybrat soubor',
        'close' => 'Zavřít',
        'download' => 'Stáhnout',
        'copy' => 'Kopírovat',
        'copied' => 'Zkopírováno',
        'copy_failed' => 'Kopírování se nezdařilo',
        'create' => 'Vytvořit',
        'create_and_add_another' => 'Vytvořit a přidat další',
        'create_and_continue' => 'Vytvořit a pokračovat',
        'save' => 'Uložit',
        'save_and_continue' => 'Uložit a pokračovat',
        'toggle_dropdown' => 'Přepnout rozbalovací nabídku',
        'toggle_navigation' => 'Přepnout navigaci',
        'show_help' => 'Zobrazit celou nápovědu',
    ],

    'batch_action_modal' => [
        'title' => 'Opravdu chcete upravit vybrané položky?',
        'content' => 'Tuto akci není možné vrátit zpět.',
        'action' => 'Pokračovat',
    ],

    'delete_modal' => [
        'title' => 'Opravdu chcete smazat tuto položku?',
        'content' => 'Tuto akci není možné vrátit zpět.',
    ],

    'action_confirmation_modal' => [
        'title' => 'Opravdu chcete %action_name%?',
        'action' => 'Potvrdit',
    ],

    'filter' => [
        'title' => 'Filtry',
        'button.clear' => 'Zrušit',
        'button.apply' => 'Aplikovat',
        'label.is_equal_to' => 'rovná se',
        'label.is_not_equal_to' => 'nerovná se',
        'label.is_greater_than' => 'je větší než',
        'label.is_greater_than_or_equal_to' => 'je větší než nebo rovno',
        'label.is_less_than' => 'je menší než',
        'label.is_less_than_or_equal_to' => 'je menší než nebo rovno',
        'label.is_between' => 'je mezi',
        'label.contains' => 'obsahuje',
        'label.contains_all' => 'obsahuje všechny',
        'label.not_contains' => 'neobsahuje',
        'label.starts_with' => 'začíná na',
        'label.ends_with' => 'končí na',
        'label.exactly' => 'je přesně',
        'label.not_exactly' => 'není přesně',
        'label.is_same' => 'je stejné',
        'label.is_not_same' => 'není stejné',
        'label.is_after' => 'je po',
        'label.is_after_or_same' => 'je po nebo stejně',
        'label.is_before' => 'je před',
        'label.is_before_or_same' => 'je před nebo stejně',
    ],

    'form' => [
        'are_you_sure' => 'Neuložili jste změny provedené v tomto formuláři.',
        'tab.error_badge_title' => '{1} Jeden neplatný vstup|{2,3,4} %count% neplatné vstupy|[5,Inf] %count% neplatných vstupů',
        'slug.confirm_text' => 'Pokud změníte slug, můžete rozbít odkazy na jiných stránkách.',
        'slug.lock' => 'Zamknout slug',
    ],

    'user' => [
        'logged_in_as' => 'Přihlášen jako',
        'unnamed' => 'Nepojmenovaný uživatel',
        'anonymous' => 'Anonymní uživatel',
        'sign_out' => 'Odhlásit se',
        'exit_impersonation' => 'Ukončit impersonaci',
    ],

    'settings' => [
        'appearance' => [
            'label' => 'Vzhled',
            'light' => 'Světlý',
            'dark' => 'Tmavý',
            'auto' => 'Automatický',
        ],
        'locale' => 'Jazyk',
        'label' => 'Nastavení',
    ],

    'layout' => [
        'collapse' => 'Sbalit',
        'expand' => 'Rozbalit',
    ],

    'login_page' => [
        'username' => 'Login',
        'password' => 'Heslo',
        'sign_in' => 'Přihlásit',
        'forgot_password' => 'Zapomněli jste heslo?',
        'remember_me' => 'Pamatuj si mě',
    ],

    'exception' => [
        'entity_not_found' => 'Tato položka již není dostupná.',
        'entity_remove' => 'Tato položka nemůže být smazána, neboť na ní závisí ostatní položky.',
        'forbidden_action' => 'Na této položce nemůže být provedena požadovaná akce.',
        'insufficient_entity_permission' => 'Nemáte dostatečná oprávnění pro přístup k této položce.',
        'general' => 'Při zpracování požadavku došlo k chybě.',
        'general_403' => 'Nemáte oprávnění k provedení této akce.',
        'general_404' => 'Požadovaná stránka nebyla nalezena.',
        'general_500' => 'Při zpracování požadavku došlo k interní chybě.',
    ],

    'file_upload' => [
        'add_file' => 'Přidat soubor',
        'add_files' => 'Přidat soubory',
        'clear_all' => 'Vymazat vše',
    ],

    'autocomplete' => [
        'no-results-found' => 'Nenalezeny žádné položky',
        'no-more-results' => 'Žádné další položky',
        'loading-more-results' => 'Načítají se další položky…',
    ],
];
