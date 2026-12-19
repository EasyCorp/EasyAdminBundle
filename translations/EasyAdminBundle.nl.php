<?php

return [
    'page_title' => [
        'dashboard' => 'Dashboard',
        'detail' => '%entity_label_singular% <small>(#%entity_short_id%)</small>',
        'edit' => '%entity_label_singular%',
        'index' => '%entity_label_plural%',
        'new' => 'Maak nieuw(e) %entity_label_singular%',
        'exception' => 'Fout|Fouten',
    ],

    'datagrid' => [
        'hidden_results' => 'Sommige resultaten konden niet worden weergegeven, toegang geweigerd.',
        'no_results' => 'Geen resultaten gevonden.',
        'sort' => 'Sorteren',
        'sort_by' => 'Sorteren op',
    ],

    'paginator' => [
        'first' => 'Eerste',
        'previous' => 'Vorige',
        'next' => 'Volgende',
        'last' => 'Laatste',
        'counter' => '<strong>%start%</strong> - <strong>%end%</strong> van <strong>%results%</strong>',
        'results' => '{0} Geen resultaten|{1} <strong>1</strong> resultaat|]1,Inf] <strong>%count%</strong> resultaten',
        'label' => 'Paginering',
        'more_pages' => 'Meer pagina\'s',
    ],

    'rating' => [
        'label' => 'Beoordeling',
        'value' => '%value% van %max%',
    ],

    'breadcrumb' => [
        'label' => 'Kruimelpad',
        'more_levels' => 'Meer niveaus',
    ],

    'label' => [
        'true' => 'Ja',
        'false' => 'Nee',
        'empty' => 'Leeg',
        'null' => 'Niets',
        'loading' => 'Laden',
        'object' => 'PHP Object',
        'inaccessible' => 'Niet toegankelijk',
        'inaccessible.explanation' => 'Getter bestaat niet voor dit veld of de eigenschap is niet public',
        'form.empty_value' => 'Geen',
    ],

    'field' => [
        'code_editor.view_code' => 'Bekijk code',
        'text_editor.view_content' => 'Bekijk inhoud',
    ],

    'steps' => [
        'status.complete' => 'Voltooid',
        'status.current' => 'Huidige stap',
        'status.upcoming' => 'Nog te doen',
    ],

    'action' => [
        'entity_actions' => 'Acties',
        'new' => 'Nieuw(e) %entity_label_singular%',
        'search' => 'Zoeken',
        'detail' => 'Bekijk',
        'edit' => 'Bewerken',
        'delete' => 'Verwijderen',
        'cancel' => 'Annuleren',
        'index' => 'Terug naar overzicht',
        'deselect' => 'Selectie ongedaan maken',
        'add_new_item' => 'Voeg een item toe',
        'remove_item' => 'Verwijder dit item',
        'choose_file' => 'Bestand kiezen',
        'close' => 'Sluiten',
        'download' => 'Downloaden',
        'copy' => 'Kopiëren',
        'copied' => 'Gekopieerd',
        'copy_failed' => 'Kopiëren mislukt',
        'create' => 'Aanmaken',
        'create_and_add_another' => 'Aanmaken en nieuwe toevoegen',
        'create_and_continue' => 'Aanmaken en verdergaan',
        'save' => 'Opslaan',
        'save_and_continue' => 'Opslaan en verdergaan',
        'toggle_dropdown' => 'Schakel vervolgkeuzemenu',
        'toggle_navigation' => 'Navigatie openen/sluiten',
        'show_help' => 'Volledige hulp tonen',
    ],

    'batch_action_modal' => [
        'title' => 'Wil je alle geselecteerde items bewerken?',
        'content' => 'Je kan deze actie niet ongedaan maken.',
        'action' => 'Verdergaan',
    ],

    'delete_modal' => [
        'title' => 'Weet je zeker dat je dit item wilt verwijderen?',
        'content' => 'Deze actie kan niet ongedaan worden gemaakt.',
    ],

    'action_confirmation_modal' => [
        'title' => 'Weet je zeker dat je wilt %action_name%?',
        'action' => 'Bevestigen',
    ],

    'filter' => [
        'title' => 'Filters',
        'button.clear' => 'Wis filters',
        'button.apply' => 'Toepassen',
        'label.is_equal_to' => 'is gelijk aan',
        'label.is_not_equal_to' => 'is niet gelijk aan',
        'label.is_greater_than' => 'is groter dan',
        'label.is_greater_than_or_equal_to' => 'is groter dan of gelijk aan',
        'label.is_less_than' => 'is minder dan',
        'label.is_less_than_or_equal_to' => 'is minder dan of gelijk aan',
        'label.is_between' => 'ligt tussen',
        'label.contains' => 'bevat',
        'label.contains_all' => 'bevat alles',
        'label.not_contains' => 'bevat niet',
        'label.starts_with' => 'start met',
        'label.ends_with' => 'eindigt met',
        'label.exactly' => 'exact',
        'label.not_exactly' => 'niet exact',
        'label.is_same' => 'is hetzelfde',
        'label.is_not_same' => 'is niet hetzelfde',
        'label.is_after' => 'is na',
        'label.is_after_or_same' => 'is na of gelijk aan',
        'label.is_before' => 'is voor',
        'label.is_before_or_same' => 'is voor of gelijk aan',
    ],

    'form' => [
        'are_you_sure' => 'Je hebt de wijzigingen op dit formulier nog niet opgeslagen.',
        'tab.error_badge_title' => 'Een ongeldige input|%count% ongeldige inputs',
        'slug.confirm_text' => 'Als je de slug wijzigt, kun je links op andere pagina\'s breken.',
        'slug.lock' => 'Slug vergrendelen',
    ],

    'user' => [
        'logged_in_as' => 'Aangemeld als',
        'unnamed' => 'Naamloze gebruiker',
        'anonymous' => 'Anonieme gebruiker',
        'sign_out' => 'Uitloggen',
        'exit_impersonation' => 'Verlaat verpersoonlijking',
    ],

    'settings' => [
        'appearance' => [
            'label' => 'Weergave',
            'light' => 'Licht',
            'dark' => 'Donker',
            'auto' => 'Automatisch',
        ],
        'locale' => 'Taal',
        'label' => 'Instellingen',
    ],

    'layout' => [
        'collapse' => 'Inklappen',
        'expand' => 'Uitklappen',
    ],

    'login_page' => [
        'username' => 'Gebruikersnaam',
        'password' => 'Wachtwoord',
        'sign_in' => 'Inloggen',
        'forgot_password' => 'Wachtwoord vergeten?',
        'remember_me' => 'Onthoud mij',
    ],

    'exception' => [
        'entity_not_found' => 'Het item is niet langer beschikbaar.',
        'entity_remove' => 'Dit item kan niet verwijderd worden omdat andere items ervan afhankelijk zijn.',
        'forbidden_action' => 'De gevraagde actie kan niet worden uitgevoerd op dit item.',
        'insufficient_entity_permission' => 'Je hebt geen toegang tot dit item.',
        'general' => 'Er is een fout opgetreden bij het verwerken van je verzoek.',
        'general_403' => 'Je hebt geen toestemming om deze actie uit te voeren.',
        'general_404' => 'De opgevraagde pagina kon niet worden gevonden.',
        'general_500' => 'Er is een interne fout opgetreden bij het verwerken van je verzoek.',
    ],

    'file_upload' => [
        'add_file' => 'Bestand toevoegen',
        'add_files' => 'Bestanden toevoegen',
        'clear_all' => 'Alles wissen',
    ],

    'autocomplete' => [
        'no-results-found' => 'Geen resultaten gevonden…',
        'no-more-results' => 'Niet meer resultaten gevonden…',
        'loading-more-results' => 'Meer resultaten laden…',
    ],
];
