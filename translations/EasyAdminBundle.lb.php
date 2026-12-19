<?php

return [
    'page_title' => [
        'dashboard' => 'Tableau de bord',
        'detail' => '%entity_label_singular% <small>(#%entity_short_id%)</small>',
        'edit' => '%entity_label_singular% beaarbechten',
        'index' => '%entity_label_plural%',
        'new' => '%entity_label_singular% erstellen',
        'exception' => 'Feeler',
    ],

    'datagrid' => [
        'hidden_results' => 'E puer Resultater kënnen opgrond vu feelende Berechtegungen net ugewise ginn.',
        'no_results' => 'Keng Resultater fonnt.',
        'sort' => 'Sortéieren',
        'sort_by' => 'Sortéieren no',
    ],

    'paginator' => [
        'first' => 'Éischt',
        'previous' => 'Zréck',
        'next' => 'Nächst',
        'last' => 'Lescht',
        'counter' => '<strong>%start%</strong> - <strong>%end%</strong> vu(n) <strong>%results%</strong>',
        'results' => '{0} Keng Resultater|{1} <strong>1</strong> Resultat|]1,Inf] <strong>%count%</strong> Resultater',
        'label' => 'Pagination', // TODO: translate
        'more_pages' => 'More pages', // TODO: translate
    ],

    'rating' => [
        'label' => 'Bewäertung',
        'value' => '%value% vun %max%',
    ],

    'breadcrumb' => [
        'label' => 'Breadcrumb', // TODO: translate
        'more_levels' => 'More levels', // TODO: translate
    ],

    'label' => [
        'true' => 'Jo',
        'false' => 'Nee',
        'empty' => 'Eidel',
        'null' => 'Null',
        'loading' => 'Gëtt gelueden',
        'object' => 'PHP-Objet',
        'inaccessible' => 'Net disponibel',
        'inaccessible.explanation' => 'Et gët keng Getter-Method fir dës Eegeschaft oder d\'Eegeschaft ass net ëffentlech',
        'form.empty_value' => 'eidel',
    ],

    'field' => [
        'code_editor.view_code' => 'Code uweisen',
        'text_editor.view_content' => 'Contenu uweisen',
    ],

    'steps' => [
        'status.complete' => 'Completed',
        'status.current' => 'Current step',
        'status.upcoming' => 'Upcoming',
    ],

    'action' => [
        'entity_actions' => 'Aktiounen',
        'new' => '%entity_label_singular% erstellen',
        'search' => 'Sichen',
        'detail' => 'Uweisen',
        'edit' => 'Änneren',
        'delete' => 'Läschen',
        'cancel' => 'Ofbriechen',
        'index' => 'Zréck bei d\'Iwwersiicht',
        'deselect' => 'Auswiel ophiewen',
        'add_new_item' => 'Neit Element dobäisetzen',
        'remove_item' => 'Element läschen',
        'choose_file' => 'Fichier auswielen',
        'close' => 'Zoumaachen',
        'download' => 'Eroflueden',
        'copy' => 'Kopéieren',
        'copied' => 'Kopéiert',
        'copy_failed' => 'Konnt net kopéiert ginn',
        'create' => 'Erstellen',
        'create_and_add_another' => 'Erstellen an e weidert Element dobäisetzen',
        'create_and_continue' => 'Erstellen a weider beaarbechten',
        'save' => 'Späicheren',
        'save_and_continue' => 'Späicheren a weider beaarbechten',
        'toggle_dropdown' => 'Dropdown-Menü ëmschalten',
        'toggle_navigation' => 'Navigatioun ëmschalten',
        'show_help' => 'Ganz Hëllef weisen',
    ],

    'batch_action_modal' => [
        'title' => 'Wëllt Dir déi ausgewielt Elementer wierklech beaarbechten?',
        'content' => 'Dës Aktioun kann net réckgängeg gemaach ginn.',
        'action' => 'Weidermaachen',
    ],

    'delete_modal' => [
        'title' => 'Soll dat Element wierklich geläscht ginn?',
        'content' => 'Dës Aktioun kann net réckgängeg gemaach ginn.',
    ],

    'action_confirmation_modal' => [
        'title' => 'Sidd Dir sécher, datt Dir %action_name% wëllt?',
        'action' => 'Confirméieren',
    ],

    'filter' => [
        'title' => 'Filteren',
        'button.clear' => 'Zerécksetzen',
        'button.apply' => 'Uwenden',
        'label.is_equal_to' => 'ass gläich',
        'label.is_not_equal_to' => 'ass net gläich',
        'label.is_greater_than' => 'ass gréisser wéi',
        'label.is_greater_than_or_equal_to' => 'ass gréisser wéi oder gläich',
        'label.is_less_than' => 'ass méi kleng wéi',
        'label.is_less_than_or_equal_to' => 'ass méi kleng wéi oder gläich',
        'label.is_between' => 'ass tëscht',
        'label.contains' => 'enthält',
        'label.contains_all' => 'enthält alles',
        'label.not_contains' => 'enthält net',
        'label.starts_with' => 'fänkt u mat',
        'label.ends_with' => 'hält op mat',
        'label.exactly' => 'ass genau',
        'label.not_exactly' => 'ass net genau',
        'label.is_same' => 'ass gläich',
        'label.is_not_same' => 'ass net gläich',
        'label.is_after' => 'ass no',
        'label.is_after_or_same' => 'ass no oder gläich',
        'label.is_before' => 'ass virun',
        'label.is_before_or_same' => 'ass virun oder gläich',
    ],

    'form' => [
        'are_you_sure' => 'D\'Änderunge sinn nach net gespäichert.',
        'tab.error_badge_title' => 'Een ongëltegt Feld|%count% ongëlteg Felder',
        'slug.confirm_text' => 'Wann Dir de "Slug" ännert, kënnen doduerch Linken op anere Säite briechen.',
        'slug.lock' => 'De Slug spären',
    ],

    'user' => [
        'logged_in_as' => 'Ugemellt als',
        'unnamed' => 'Onbekannte Benotzer',
        'anonymous' => 'Anonyme Benotzer',
        'sign_out' => 'Ofmellen',
        'exit_impersonation' => 'Benotzerimitatioun verloossen',
    ],

    'settings' => [
        'appearance' => [
            'label' => 'Ausgesinn',
            'light' => 'Hell',
            'dark' => 'Däischter',
            'auto' => 'Automatesch',
        ],
        'locale' => 'Sprooch',
        'label' => 'Astellungen',
    ],

    'layout' => [
        'collapse' => 'Zesummeklappen',
        'expand' => 'Opklappen',
    ],

    'login_page' => [
        'username' => 'Benotzernumm',
        'password' => 'Passwuert',
        'sign_in' => 'Login',
        'forgot_password' => 'Passwuert vergiess?',
        'remember_me' => 'Bei der nächster Kéier automatesch umellen',
    ],

    'exception' => [
        'entity_not_found' => 'Dëst Element ass net méi disponibel.',
        'entity_remove' => 'Dëst Element kann net geläscht ginn, well aner Elementer dovun ofhänken.',
        'forbidden_action' => 'Déi gewënscht Aktioun ka mat dësem Element net ausgefouert ginn.',
        'insufficient_entity_permission' => 'Dir hutt keng Berechtegung op dëst Element zouzegräifen.',
        'general' => 'An error occurred while processing your request.',
        'general_403' => 'You don\'t have permission to perform this action.',
        'general_404' => 'The requested page could not be found.',
        'general_500' => 'An internal error occurred while processing your request.',
    ],

    'file_upload' => [
        'add_file' => 'Fichier dobäisetzen',
        'add_files' => 'Fichieren dobäisetzen',
        'clear_all' => 'Alles läschen',
    ],

    'autocomplete' => [
        'no-results-found' => 'Keng Resultater fonnt',
        'no-more-results' => 'Keng weider Resultater',
        'loading-more-results' => 'Méi Resultater gi lueden…',
    ],
];
