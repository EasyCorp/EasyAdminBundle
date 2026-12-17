import TomSelect from 'tom-select';
import { RecursivePartial } from 'tom-select/dist/esm/types/core.js';
import { TomSettings } from 'tom-select/dist/esm/types/settings.js';

//ea.autocomplete.connect
export type EAAutocompleteConnectEvent = CustomEvent<{
    tomSelect: TomSelect;
    config: RecursivePartial<TomSettings>;
    prefix: 'autocomplete';
}>;
//ea.autocomplete.pre-connect
export type EAAutocompletePreConnectEvent = CustomEvent<{
    config: RecursivePartial<TomSettings>;
    prefix: 'autocomplete';
}>;
//ea.badge.dismiss
export type EABadgeDismissEvent = CustomEvent<{
    badge: HTMLElement;
}>;
//ea.collection.item-added
export type EACollectionItemAddedEvent = CustomEvent<{
    newElement: HTMLElement;
    collection: HTMLElement;
}>;
//ea.collection.item-removed
export type EACollectionItemRemovedEvent = CustomEvent<{
    deletedElement: HTMLElement;
    collection: HTMLElement;
}>;
//ea.index.rows-added (dispatched by the application, not by EasyAdmin)
export type EAIndexRowsAddedEvent = Event;
//ea.form.submit
export type EAFormSubmitEvent = CustomEvent<{
    page: 'new' | 'edit';
    form: HTMLFormElement;
}>;
//ea.form.error
export type EAFormErrorEvent = CustomEvent<{
    page: 'new' | 'edit';
    form: HTMLFormElement;
}>;
//ea.copy-button.copied
export type EACopyButtonCopiedEvent = CustomEvent<{
    text: string;
}>;
//ea.copy-button.failed
export type EACopyButtonFailedEvent = CustomEvent<{
    text: string;
}>;
//ea.toggle-group.change
export type EAToggleGroupChangeEvent = CustomEvent<{
    item: HTMLButtonElement;
    group: HTMLElement | null;
    pressed: boolean;
    value: string;
    values: string[];
}>;

declare global {
    interface HTMLElementEventMap {
        'ea.autocomplete.connect': EAAutocompleteConnectEvent;
        'ea.autocomplete.pre-connect': EAAutocompletePreConnectEvent;
        'ea.badge.dismiss': EABadgeDismissEvent;
        'ea.copy-button.copied': EACopyButtonCopiedEvent;
        'ea.copy-button.failed': EACopyButtonFailedEvent;
        'ea.toggle-group.change': EAToggleGroupChangeEvent;
    }
    interface DocumentEventMap {
        'ea.autocomplete.connect': EAAutocompleteConnectEvent;
        'ea.autocomplete.pre-connect': EAAutocompletePreConnectEvent;
        'ea.badge.dismiss': EABadgeDismissEvent;
        'ea.collection.item-added': EACollectionItemAddedEvent;
        'ea.collection.item-removed': EACollectionItemRemovedEvent;
        'ea.copy-button.copied': EACopyButtonCopiedEvent;
        'ea.copy-button.failed': EACopyButtonFailedEvent;
        'ea.index.rows-added': EAIndexRowsAddedEvent;
        'ea.form.submit': EAFormSubmitEvent;
        'ea.form.error': EAFormErrorEvent;
        'ea.toggle-group.change': EAToggleGroupChangeEvent;
    }
}
