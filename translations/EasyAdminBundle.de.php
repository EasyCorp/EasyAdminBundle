<?php

return [
    'page_title' => [
        'dashboard' => 'Dashboard',
        'detail' => '%entity_label_singular% <small>(#%entity_short_id%)</small>',
        'edit' => '%entity_label_singular% bearbeiten',
        'index' => '%entity_label_plural%',
        'new' => '%entity_label_singular% erstellen',
        'exception' => 'Fehler',
    ],

    'datagrid' => [
        'hidden_results' => 'Einige Ergebnisse können aufgrund fehlender Berechtigungen nicht angezeigt werden.',
        'no_results' => 'Keine Ergebnisse gefunden.',
        'sort' => 'Sortieren',
        'sort_by' => 'Sortieren nach',
    ],

    'paginator' => [
        'first' => 'Erste',
        'previous' => 'Zurück',
        'next' => 'Nächste',
        'last' => 'Letzte',
        'counter' => '<strong>%start%</strong> - <strong>%end%</strong> von <strong>%results%</strong>',
        'results' => '{0} Keine Ergebnisse|{1} <strong>1</strong> Ergebnis|]1,Inf] <strong>%count%</strong> Ergebnisse',
        'label' => 'Seitennummerierung',
        'more_pages' => 'Mehr Seiten',
    ],

    'rating' => [
        'label' => 'Bewertung',
        'value' => '%value% von %max%',
    ],

    'breadcrumb' => [
        'label' => 'Brotkrümelnavigation',
        'more_levels' => 'Weitere Ebenen',
    ],

    'label' => [
        'true' => 'Ja',
        'false' => 'Nein',
        'empty' => 'Leer',
        'null' => 'Null',
        'loading' => 'Wird geladen',
        'object' => 'PHP-Objekt',
        'inaccessible' => 'Nicht zugreifbar',
        'inaccessible.explanation' => 'Es gibt keine Getter-Methode für diese Eigenschaft oder die Eigenschaft ist nicht public',
        'form.empty_value' => 'kein Wert',
    ],

    'field' => [
        'code_editor.view_code' => 'Code anzeigen',
        'text_editor.view_content' => 'Inhalt anzeigen',
    ],

    'steps' => [
        'status.complete' => 'Abgeschlossen',
        'status.current' => 'Aktueller Schritt',
        'status.upcoming' => 'Ausstehend',
    ],

    'action' => [
        'entity_actions' => 'Aktionen',
        'new' => '%entity_label_singular% erstellen',
        'search' => 'Suchen',
        'detail' => 'Anzeigen',
        'edit' => 'Ändern',
        'delete' => 'Löschen',
        'cancel' => 'Abbrechen',
        'index' => 'Zurück zur Übersicht',
        'deselect' => 'Auswahl aufheben',
        'add_new_item' => 'Neues Element hinzufügen',
        'remove_item' => 'Element entfernen',
        'choose_file' => 'Datei auswählen',
        'close' => 'Schließen',
        'download' => 'Herunterladen',
        'copy' => 'Kopieren',
        'copied' => 'Kopiert',
        'copy_failed' => 'Kopieren fehlgeschlagen',
        'create' => 'Erstellen',
        'create_and_add_another' => 'Erstellen und weiteres Element hinzufügen',
        'create_and_continue' => 'Erstellen und weiter bearbeiten',
        'save' => 'Speichern',
        'save_and_continue' => 'Speichern und weiter bearbeiten',
        'toggle_dropdown' => 'Dropdown umschalten',
        'toggle_navigation' => 'Navigation umschalten',
        'show_help' => 'Ganze Hilfe anzeigen',
    ],

    'batch_action_modal' => [
        'title' => 'Möchten Sie die ausgewählten Elemente wirklich verändern?',
        'content' => 'Diese Aktion kann nicht rückgängig gemacht werden.',
        'action' => 'Fortfahren',
    ],

    'delete_modal' => [
        'title' => 'Soll das Element wirklich gelöscht werden?',
        'content' => 'Diese Aktion kann nicht rückgängig gemacht werden.',
    ],

    'action_confirmation_modal' => [
        'title' => 'Sind Sie sicher, dass Sie %action_name% möchten?',
        'action' => 'Bestätigen',
    ],

    'filter' => [
        'title' => 'Filtern',
        'button.clear' => 'Zurücksetzen',
        'button.apply' => 'Anwenden',
        'label.is_equal_to' => 'ist gleich',
        'label.is_not_equal_to' => 'ist nicht gleich',
        'label.is_greater_than' => 'ist größer als',
        'label.is_greater_than_or_equal_to' => 'ist größer oder gleich',
        'label.is_less_than' => 'ist kleiner als',
        'label.is_less_than_or_equal_to' => 'ist kleiner oder gleich',
        'label.is_between' => 'ist zwischen',
        'label.contains' => 'enthält',
        'label.contains_all' => 'enthält alle',
        'label.not_contains' => 'enthält nicht',
        'label.starts_with' => 'beginnt mit',
        'label.ends_with' => 'endet mit',
        'label.exactly' => 'ist genau',
        'label.not_exactly' => 'ist nicht genau',
        'label.is_same' => 'ist gleich',
        'label.is_not_same' => 'ist nicht gleich',
        'label.is_after' => 'ist nach',
        'label.is_after_or_same' => 'ist nach oder gleich',
        'label.is_before' => 'ist vor',
        'label.is_before_or_same' => 'ist vor oder gleich',
    ],

    'form' => [
        'are_you_sure' => 'Vorgenommene Änderungen wurden noch nicht gespeichert.',
        'tab.error_badge_title' => 'Eine ungültige Eingabe|%count% ungültige Eingaben',
        'slug.confirm_text' => 'Wenn Sie den Slug ändern, kann dies Links auf anderen Seiten beschädigen.',
        'slug.lock' => 'Slug sperren',
    ],

    'user' => [
        'logged_in_as' => 'Angemeldet als',
        'unnamed' => 'Unbenannter Benutzer',
        'anonymous' => 'Anonymer Benutzer',
        'sign_out' => 'Abmelden',
        'exit_impersonation' => 'Benutzerimitation verlassen',
    ],

    'settings' => [
        'appearance' => [
            'label' => 'Erscheinungsbild',
            'light' => 'Hell',
            'dark' => 'Dunkel',
            'auto' => 'Automatisch',
        ],
        'locale' => 'Sprache',
        'label' => 'Einstellungen',
    ],

    'layout' => [
        'collapse' => 'Einklappen',
        'expand' => 'Ausklappen',
    ],

    'login_page' => [
        'username' => 'Benutzername',
        'password' => 'Passwort',
        'sign_in' => 'Login',
        'forgot_password' => 'Passwort vergessen?',
        'remember_me' => 'Beim nächsten Mal automatisch anmelden',
    ],

    'exception' => [
        'entity_not_found' => 'Dieses Element ist nicht mehr verfügbar.',
        'entity_remove' => 'Dieses Element kann nicht gelöscht werden, weil andere Elemente davon abhängen.',
        'forbidden_action' => 'Die gewünschte Aktion kann mit diesem Element nicht ausgeführt werden.',
        'insufficient_entity_permission' => 'Sie haben keine Berechtigung, auf dieses Element zuzugreifen.',
        'general' => 'Bei der Verarbeitung Ihrer Anfrage ist ein Fehler aufgetreten.',
        'general_403' => 'Sie haben keine Berechtigung, diese Aktion auszuführen.',
        'general_404' => 'Die angeforderte Seite wurde nicht gefunden.',
        'general_500' => 'Bei der Verarbeitung Ihrer Anfrage ist ein interner Fehler aufgetreten.',
    ],

    'file_upload' => [
        'add_file' => 'Datei hinzufügen',
        'add_files' => 'Dateien hinzufügen',
        'clear_all' => 'Alle löschen',
    ],

    'autocomplete' => [
        'no-results-found' => 'Keine Übereinstimmungen gefunden',
        'no-more-results' => 'Keine weiteren Ergebnisse',
        'loading-more-results' => 'Lade mehr Ergebnisse…',
    ],
];
