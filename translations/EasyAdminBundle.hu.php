<?php

return [
    'page_title' => [
        'dashboard' => 'Vezérlőpult',
        'detail' => '%entity_label_singular% <small>(#%entity_short_id%)</small>',
        'edit' => '%entity_label_singular% szerkesztése',
        'index' => '%entity_label_plural%',
        'new' => 'Új %entity_label_singular% létrehozása',
        'exception' => 'Hiba|Hibák',
    ],

    'datagrid' => [
        'hidden_results' => 'Néhány találat nem megjeleníthető, mert nincs megfelelő jogosultsága',
        'no_results' => 'Nincs találat.',
        'sort' => 'Rendezés',
        'sort_by' => 'Rendezés alapja',
    ],

    'paginator' => [
        'first' => 'Első',
        'previous' => 'Előző',
        'next' => 'Következő',
        'last' => 'Utolsó',
        'counter' => '<strong>%start%</strong> - <strong>%end%</strong> / <strong>%results%</strong>',
        'results' => '{0} Nincs találat|[1,Inf] <strong>%count%</strong> találat',
        'label' => 'Lapozás',
        'more_pages' => 'További oldalak',
    ],

    'rating' => [
        'label' => 'Értékelés',
        'value' => '%value% / %max%',
    ],

    'breadcrumb' => [
        'label' => 'Morzsamenü',
        'more_levels' => 'További szintek',
    ],

    'label' => [
        'true' => 'Igen',
        'false' => 'Nem',
        'empty' => 'Üresen hagy',
        'null' => 'Nincs beállítva',
        'loading' => 'Betöltés',
        'object' => 'PHP objektum',
        'inaccessible' => 'Elérhetetlen',
        'inaccessible.explanation' => 'A getter metódus nem létezik ehhez a mezőhöz vagy a tulajdonság nem publikus.',
        'form.empty_value' => 'Nincs',
    ],

    'field' => [
        'code_editor.view_code' => 'Kód megtekintése',
        'text_editor.view_content' => 'Tartalom megtekintése',
    ],

    'steps' => [
        'status.complete' => 'Kész',
        'status.current' => 'Aktuális lépés',
        'status.upcoming' => 'Függőben',
    ],

    'action' => [
        'entity_actions' => 'Műveletek',
        'new' => 'Új %entity_label_singular% létrehozása',
        'search' => 'Keresés',
        'detail' => 'Megtekintés',
        'edit' => 'Szerkesztés',
        'delete' => 'Törlés',
        'cancel' => 'Mégsem',
        'index' => 'Vissza a listához',
        'deselect' => 'Kiválasztás megszüntetése',
        'add_new_item' => 'Új elem létrehozása',
        'remove_item' => 'Elem eltávolítása',
        'choose_file' => 'Fájl kiválasztása',
        'close' => 'Bezárás',
        'download' => 'Letöltés',
        'copy' => 'Másolás',
        'copied' => 'Másolva',
        'copy_failed' => 'A másolás nem sikerült',
        'create' => 'Létrehozás',
        'create_and_add_another' => 'Létrehozás és új hozzáadása',
        'create_and_continue' => 'Létrehozás és szerkesztés',
        'save' => 'Mentés',
        'save_and_continue' => 'Mentés és szerkesztés',
        'toggle_dropdown' => 'Legördülő menü váltása',
        'toggle_navigation' => 'Navigáció váltása',
        'show_help' => 'A teljes súgó megjelenítése',
    ],

    'batch_action_modal' => [
        'title' => 'Valóban módosítja a kiválasztott elemeket?',
        'content' => 'Nincs lehetőség a művelet visszavonására',
        'action' => 'Folytatás',
    ],

    'delete_modal' => [
        'title' => 'Biztos benne, hogy törli ezt az elemet?',
        'content' => 'Ez a művelet visszavonhatatlan.',
    ],

    'action_confirmation_modal' => [
        'title' => 'Biztosan szeretné %action_name%?',
        'action' => 'Megerősítés',
    ],

    'filter' => [
        'title' => 'Szűrők',
        'button.clear' => 'Töröl',
        'button.apply' => 'Alkalmaz',
        'label.is_equal_to' => 'egyenlő',
        'label.is_not_equal_to' => 'nem egyenlő',
        'label.is_greater_than' => 'nagyobb',
        'label.is_greater_than_or_equal_to' => 'nagyobb vagy egyenlő',
        'label.is_less_than' => 'kisebb',
        'label.is_less_than_or_equal_to' => 'kisebb vagy egyenlő',
        'label.is_between' => 'kettő között',
        'label.contains' => 'tartalmazza',
        'label.contains_all' => 'tartalmaz mindent',
        'label.not_contains' => 'nem tartalmazza',
        'label.starts_with' => 'így kezdődik',
        'label.ends_with' => 'így végződik',
        'label.exactly' => 'pontosan',
        'label.not_exactly' => 'nem pontosan',
        'label.is_same' => 'megegyezik',
        'label.is_not_same' => 'nem egyezik meg',
        'label.is_after' => 'későbbi',
        'label.is_after_or_same' => 'későbbi vagy egyezik',
        'label.is_before' => 'korábbi',
        'label.is_before_or_same' => 'korábbi vagy egyezik',
    ],

    'form' => [
        'are_you_sure' => 'A formon végzett módosítások nem lettek elmentve.',
        'tab.error_badge_title' => 'Érvénytelen mező|%count% érvénytelen mező',
        'slug.confirm_text' => 'Ha megváltoztatja, akkor elérhetetlenné válhatnak más oldalakon szereplő hivatkozások.',
        'slug.lock' => 'Lock the slug',
    ],

    'user' => [
        'logged_in_as' => 'Belépve mint',
        'unnamed' => 'Névtelen felhasználó',
        'anonymous' => 'Anonim felhasználó',
        'sign_out' => 'Kilépés',
        'exit_impersonation' => 'Megszemélyesítés vége',
    ],

    'settings' => [
        'appearance' => [
            'label' => 'Megjelenés',
            'light' => 'Világos',
            'dark' => 'Sötét',
            'auto' => 'Automatikus',
        ],
        'locale' => 'Nyelv',
        'label' => 'Beállítások',
    ],

    'layout' => [
        'collapse' => 'Összecsukás',
        'expand' => 'Kibontás',
    ],

    'login_page' => [
        'username' => 'Felhasználónév',
        'password' => 'Jelszó',
        'sign_in' => 'Belépés',
        'forgot_password' => 'Elfelejtette jelszavát?',
        'remember_me' => 'Emlékezzen rám',
    ],

    'exception' => [
        'entity_not_found' => 'Ez az elem már nem elérhető.',
        'entity_remove' => 'Ez az elem nem törölhető más kapcsolódó adatok miatt.',
        'forbidden_action' => 'A kért művelet nem hajtható végre ezen az elemen.',
        'insufficient_entity_permission' => 'Nincs megfelelő jogosultsága az elemhez.',
        'general' => 'Hiba történt a kérés feldolgozása közben.',
        'general_403' => 'Nincs jogosultsága a művelet végrehajtásához.',
        'general_404' => 'A kért oldal nem található.',
        'general_500' => 'Belső hiba történt a kérés feldolgozása közben.',
    ],

    'file_upload' => [
        'add_file' => 'Fájl hozzáadása',
        'add_files' => 'Fájlok hozzáadása',
        'clear_all' => 'Összes törlése',
    ],

    'autocomplete' => [
        'no-results-found' => 'Nincs találat',
        'no-more-results' => 'Nincs több találat',
        'loading-more-results' => 'Töltés…',
    ],
];
