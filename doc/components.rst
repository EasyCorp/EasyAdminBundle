Twig Components
===============

EasyAdmin uses `Twig Components`_ to render many parts of its interface, such
as buttons, badges, icons, modal windows and dropdown menus. These components
are registered under the ``ea:`` prefix and you can also use them in your own
templates (e.g. when overriding backend templates or creating custom admin pages).

This appendix is a practical guide to those components. It doesn't describe
every option of every component; instead, it shows how to accomplish the most
common tasks with each of them.

All components share the same behavior for passing options ("props"): they are
passed as regular HTML attributes, and boolean props are enabled by adding the
attribute name without any value:

.. code-block:: twig

    <twig:ea:Alert variant="warning" title="{{ alert_title }}" withDismissButton>
        Some important message.
    </twig:ea:Alert>

In addition, any other attribute added to a component (``class``, ``id``,
``data-*``, etc.) is merged into the attributes of its root HTML element:

.. code-block:: twig

    <twig:ea:Badge color="success" class="product-status" data-status="published">
        Published
    </twig:ea:Badge>

ActionMenu
----------

Renders a dropdown menu of related actions, like the one that displays the
entity actions and the :ref:`groups of actions <actions-grouping>` on the
index page. Build the menu by combining its subcomponents: a ``Button`` that
toggles the dropdown, an ``Overlay`` that wraps the menu contents, and an
``ActionList`` with the menu items:

.. code-block:: twig

    <twig:ea:ActionMenu>
        <twig:ea:ActionMenu:Button>
            <twig:ea:Icon name="internal:dots-horizontal"/>
        </twig:ea:ActionMenu:Button>

        <twig:ea:ActionMenu:Overlay>
            <twig:ea:ActionMenu:ActionList>
                <twig:ea:ActionMenu:ActionList:Item label="Edit" icon="internal:edit" url="/products/24/edit"/>
                <twig:ea:ActionMenu:ActionList:Item label="Duplicate" url="/products/24/duplicate"/>
                <twig:ea:ActionMenu:ActionList:Divider/>
                <twig:ea:ActionMenu:ActionList:Item label="Delete" icon="internal:delete" url="/products/24/delete" renderAsForm/>
            </twig:ea:ActionMenu:ActionList>
        </twig:ea:ActionMenu:Overlay>
    </twig:ea:ActionMenu>

Items render a link that performs a ``GET`` request by default. For actions
that modify data (like the "Delete" item above), add the ``renderAsForm`` prop
to submit the item URL with a ``POST`` request instead.

Use the ``Header`` subcomponent to add titles to groups of items, and the
``Content`` subcomponent to insert any custom markup in the menu:

.. code-block:: twig

    <twig:ea:ActionMenu:ActionList>
        <twig:ea:ActionMenu:ActionList:Header label="Download" icon="internal:download"/>
        <twig:ea:ActionMenu:ActionList:Item label="As HTML" url="/reports/download?type=html"/>
        <twig:ea:ActionMenu:ActionList:Item label="As PDF" url="/reports/download?type=pdf"/>
        <twig:ea:ActionMenu:ActionList:Divider/>
        <twig:ea:ActionMenu:ActionList:Content>
            <small class="px-3">Reports are rebuilt early every morning.</small>
        </twig:ea:ActionMenu:ActionList:Content>
    </twig:ea:ActionMenu:ActionList>

Menu items can also open a nested submenu. This is what EasyAdmin renders for
each :ref:`group of actions <actions-grouping>` of the index page, using the
``ItemGroup`` subcomponent. It expects the action group object in its ``group``
prop (it doesn't compose the submenu from individual items), so it's only
useful in templates rendered by EasyAdmin. When the group defines a main
action, the item is rendered as a split button: clicking on the label runs the
main action and clicking on the arrow opens the submenu.

.. code-block:: twig

    <twig:ea:ActionMenu:ActionList hasSubmenus>
        {% for item in entity.actions %}
            {% if item.isActionGroup %}
                <twig:ea:ActionMenu:ActionList:ItemGroup group="{{ item }}" entity="{{ entity }}"/>
            {% endif %}
        {% endfor %}
    </twig:ea:ActionMenu:ActionList>

Selectable Items
~~~~~~~~~~~~~~~~

Menus can also include selectable options, rendered with a trailing checkmark.
Wrap the items with ``RadioList`` (options are mutually exclusive) or
``CheckboxList`` (multiple options can be selected at the same time) and pass
the ``selected`` prop to each item:

.. code-block:: twig

    <twig:ea:ActionMenu:ActionList>
        <twig:ea:ActionMenu:ActionList:RadioList label="Theme">
            <twig:ea:ActionMenu:ActionList:Item label="Light" url="?theme=light" selected="{{ theme == 'light' }}"/>
            <twig:ea:ActionMenu:ActionList:Item label="Dark" url="?theme=dark" selected="{{ theme == 'dark' }}"/>
        </twig:ea:ActionMenu:ActionList:RadioList>
    </twig:ea:ActionMenu:ActionList>

.. note::

    These components only render the selection state; updating it when the
    user clicks on an item is up to your own server-side or JavaScript code.

Alert
-----

Highlights important messages that require the user's attention. EasyAdmin
uses it, for example, to render the
:ref:`flash messages <customizing-flash-messages>` of your application:

.. code-block:: twig

    <twig:ea:Alert>Your changes have been saved.</twig:ea:Alert>

    <twig:ea:Alert variant="danger">Your password is about to expire.</twig:ea:Alert>

The ``variant`` prop accepts the usual Bootstrap values (``primary``,
``success``, ``warning``, ``danger``, etc.; default: ``info``). Add an optional
``icon``, a ``title`` and a dismiss button as follows:

.. code-block:: twig

    <twig:ea:Alert variant="warning" icon="fa-triangle-exclamation" title="Disk space low" withDismissButton>
        The server is running out of disk space.
    </twig:ea:Alert>

Use the ``title`` block instead of the ``title`` prop when the title needs
custom markup. If the alert requires the user to do something, add buttons or
links in the ``actions`` block:

.. code-block:: twig

    <twig:ea:Alert variant="info" title="New version available">
        A new EasyAdmin version has been released.

        <twig:block name="actions">
            <twig:ea:Button href="/changelog" size="sm">Read the changelog</twig:ea:Button>
        </twig:block>
    </twig:ea:Alert>

Badge
-----

Renders a small colored label, commonly used for statuses, counts and tags
(it's also what :doc:`ChoiceField </fields/ChoiceField>` uses to render its
values as badges):

.. code-block:: twig

    <twig:ea:Badge>Draft</twig:ea:Badge>

    <twig:ea:Badge color="success">Published</twig:ea:Badge>

The ``color`` prop accepts the usual Bootstrap values (``primary``,
``secondary``, ``success``, ``danger``, ``warning``, ``info``, ``light`` and
``dark``) plus ``default`` (the neutral gray color used when you don't set
any color). Any other value is added as a ``badge-{color}`` CSS class, so you
can define your own colors.

The ``variant`` prop defines the visual style of the badge:

* ``light`` (default): a light background with a thin border of the same color;
* ``solid``: a dark background with white or dark text;
* ``outline``: a gray border with no background;
* ``dot``: like ``outline``, plus a small circle (called "status dot")
  before the text.

.. code-block:: twig

    <twig:ea:Badge color="success" variant="dot">Online</twig:ea:Badge>

    <twig:ea:Badge color="danger" variant="solid">Overdue</twig:ea:Badge>

When a badge doesn't set its variant, it uses the one configured with the
``setBadgeVariant()`` method of the :ref:`CRUD design options <crud-design-options>`.
Call that method in your dashboard to change the style of all the badges of
the backend, or in a CRUD controller to change only the badges of that
controller.
The fields that display their values as badges (e.g. ``ChoiceField`` with
the ``renderAsBadges`` option) also define a ``setBadgeVariant()`` method to
change only the badges of that field.

Add optional leading and/or trailing icons with the ``icon`` and ``endIcon``
props, choose the size with ``size`` (``sm``, ``md`` or ``lg``) and create
pill-shaped badges with ``radius="full"``:

.. code-block:: twig

    <twig:ea:Badge color="danger" icon="fa-circle-exclamation">Out of stock</twig:ea:Badge>

    <twig:ea:Badge variant="outline" endIcon="fa-arrow-right">See all</twig:ea:Badge>

    <twig:ea:Badge color="primary" radius="full" size="sm">12</twig:ea:Badge>

Add the ``dismissible`` prop to display a button to remove the badge (e.g.
in a list of tags). The button doesn't do anything on its own, so add your
own JavaScript code to handle its ``click`` events:

.. code-block:: twig

    <twig:ea:Badge variant="outline" dismissible data-tag-id="{{ tag.id }}">{{ tag.name }}</twig:ea:Badge>

The contents of the badge can include other elements, like images (e.g.
avatars) or the ``Flag`` component. They are resized to the height of the
badge:

.. code-block:: twig

    <twig:ea:Badge variant="outline">
        <img src="{{ user.avatarUrl }}" alt=""> {{ user.name }}
    </twig:ea:Badge>

    <twig:ea:Badge variant="outline"><twig:ea:Flag countryCode="JP"/> Japan</twig:ea:Badge>

Button
------

Renders a button as a ``<button>``, ``<a>`` or ``<form>`` element, with an
optional icon and a label:

.. code-block:: twig

    <twig:ea:Button type="button">Cancel</twig:ea:Button>

    <twig:ea:Button color="primary" icon="fa-check">Save changes</twig:ea:Button>

The ``color`` prop defines what the button means: ``default`` (a neutral gray,
used when you don't set any color), ``primary`` (the primary color of your
theme), ``success``, ``warning``, ``danger`` and ``info``. Any other value is
added as a ``btn-{color}`` CSS class, so you can define your own colors.

The ``variant`` prop defines the visual style of the button, and it works with
every color:

* ``solid``: a solid background. Use it for the main action of the page and
  to confirm destructive actions;
* ``outline``: only a border; the background is shown when hovering the button;
* ``light``: a soft background of the button color, with no border;
* ``ghost``: no background or border until you hover the button;
* ``link``: only the text, which is underlined when hovering the button.

When a button doesn't set its variant, it uses the one of its color: ``solid``
for ``primary``, ``outline`` for ``default`` and ``light`` for the other colors:

.. code-block:: twig

    <twig:ea:Button color="danger" variant="solid">Delete forever</twig:ea:Button>

    <twig:ea:Button color="danger" variant="ghost">Delete</twig:ea:Button>

    <twig:ea:Button variant="ghost" icon="fa-xmark" aria-label="Close"/>

Set the ``href`` prop to render a link that looks like a button, or the
``action`` prop (and optionally ``method``) to render the button inside its
own form:

.. code-block:: twig

    <twig:ea:Button href="/invoices/new" color="primary">New invoice</twig:ea:Button>

    <twig:ea:Button action="/invoices/42" method="DELETE" color="danger">
        Delete invoice
    </twig:ea:Button>

The component chooses the HTML element for you: ``<a>`` when there's a
``href``, ``<form>`` when there's an ``action`` and ``<button>`` otherwise.
Set the ``htmlElement`` prop (``a``, ``form`` or ``button``) only when you
need a different element.

Other props are ``size`` (``sm``, ``md`` or ``lg``), ``withTrailingIcon`` (to
display the icon after the label), ``inactive`` (to disable the button) and
``isBlock`` (to take all the available width).

Checkbox
--------

Renders a checkbox and its label with the same look as the checkboxes of the
EasyAdmin forms. Extra attributes (``id``, ``class``, ``data-*``, etc.) are
added to the ``<input>`` element, not to the root element:

.. code-block:: twig

    <twig:ea:Checkbox name="newsletter" label="Send me the monthly newsletter" checked/>

    {# when submitting the form, this sends terms=accepted #}
    <twig:ea:Checkbox name="terms" value="accepted" label="I accept the terms" required/>

The label is linked to the checkbox with the ``id`` of the input. If you don't
pass an ``id``, the component generates one. Use the contents of the component
instead of the ``label`` prop when the label needs HTML:

.. code-block:: twig

    <twig:ea:Checkbox name="terms" value="accepted">
        I accept the <a href="{{ path('terms') }}">terms of service</a>
    </twig:ea:Checkbox>

Add the ``disabled`` prop so the checkbox can't be changed (its value is not
submitted either) and the ``invalid`` prop to display it with the error style
(it also adds the ``aria-invalid`` attribute). To display a single on/off
option as a toggle, use the ``Switch`` component instead.

Field
-----

Renders a form row: a label, a form control, an optional help text and an
optional error message. It uses the same HTML and CSS classes as the forms
that EasyAdmin creates for your entities, so you can build your own forms
(e.g. in :ref:`custom admin pages <content-page-template>`) that look exactly
the same:

.. code-block:: twig

    <twig:ea:Field label="Email" for="contact-email" help="We never share it." required>
        <twig:ea:Input type="email" id="contact-email" name="email" required
            aria-describedby="contact-email_help"/>
    </twig:ea:Field>

The ``for`` prop is the ``id`` of the form control described by the label.
The ``required`` prop of the field only displays the required mark in the
label; add the ``required`` prop to the control too, as in the example above.

.. caution::

    The field can't change the attributes of the control inside it. The help
    text element gets the ``{for}_help`` id and the error message element gets
    the ``{for}_error`` id, but you must add them yourself to the
    ``aria-describedby`` attribute of the control. Otherwise, screen readers
    don't read the help text and the error message with the control:

    .. code-block:: twig

        <twig:ea:Field label="Price" for="product-price" error="{{ price_error }}">
            <twig:ea:Input type="number" id="product-price" name="price"
                invalid="{{ price_error is not empty }}"
                aria-describedby="{{ price_error ? 'product-price_error' }}"/>
        </twig:ea:Field>

    The error message element only exists when there's an error, so don't
    reference it in the other cases.

When there's an error message, the field and its control are displayed with
the error style. Add the ``invalid`` prop to the control too, as in the
example above, so screen readers know that its value is not valid.

When the field describes a group of controls (e.g. several checkboxes or radio
buttons), don't pass the ``for`` prop. The field is rendered as a
``<fieldset>`` element and its label as the ``<legend>`` of the group. In this
case, the ``aria-describedby`` attribute of the ``<fieldset>`` references the
help text and the error message, so you don't have to add it:

.. code-block:: twig

    <twig:ea:Field label="Shipping method">
        <twig:ea:Radio name="shipping" value="standard" label="Standard" checked/>
        <twig:ea:Radio name="shipping" value="express" label="Express"/>
    </twig:ea:Field>

Use the ``label``, ``help`` and ``error`` blocks instead of the props of the
same name when their contents need HTML:

.. code-block:: twig

    <twig:ea:Field for="password">
        <twig:block name="label">
            Password <small>(at least 12 characters)</small>
        </twig:block>
        <twig:block name="content">
            <twig:ea:Input type="password" id="password" name="password"
                aria-describedby="password_help"/>
        </twig:block>
        <twig:block name="help">Read the <a href="...">password rules</a>.</twig:block>
    </twig:ea:Field>

.. note::

    These components only render the form controls. Your own template must
    add the ``<form>`` element, the CSRF token field and the submit button,
    and your own controller must process the submitted data. If your form is
    a Symfony form, don't use these components:
    :ref:`apply the EasyAdmin form theme to it <custom-pages-symfony-forms>`.

Flag
----

Renders the flag of a country as an inline SVG image (it's the same flag
displayed by :doc:`CountryField </fields/CountryField>`). Pass the two-letter
`ISO 3166-1 alpha-2`_ code of the country and, optionally, display the country
name next to the flag:

.. code-block:: twig

    <twig:ea:Flag countryCode="JP"/>

    <twig:ea:Flag countryCode="JP" showName/>

    {# use countryName to display a custom name instead of the default
       country name provided by the Intl component #}
    <twig:ea:Flag countryCode="JP" showName countryName="Nippon"/>

Flags are ``17px`` tall by default; change that with the ``height`` prop
(width is adjusted automatically):

.. code-block:: twig

    <twig:ea:Flag countryCode="JP" height="{{ 24 }}"/>

Flags have rounded corners and a subtle outline, so flags with white areas
(like the flags of Japan or Poland) don't blend into the background. They
look the same outside EasyAdmin too, because these styles are included in
the HTML of the flag and you don't have to load any CSS file. Use the
``radius`` prop to change the corners (``none``, ``sm``, ``md``, ``lg`` or
``full``) and the ``bordered`` prop to remove the outline:

.. code-block:: twig

    <twig:ea:Flag countryCode="JP" radius="md"/>

    <twig:ea:Flag countryCode="JP" bordered="{{ false }}"/>

    {# renders the original flag, without any style #}
    <twig:ea:Flag countryCode="JP" radius="none" bordered="{{ false }}"/>

You can also customize flags with these CSS variables, which you can define
in any parent element (e.g. ``:root``) or in the ``style`` attribute of the
component:

* ``--flag-radius``: the radius used when the ``radius`` prop is not set
  (default: ``2px``);
* ``--flag-outline-color``: the color of the outline (default: the text
  color with 20% opacity);
* ``--flag-outline-offset``: the offset of the outline (default: ``-1px``,
  which draws it inside the flag);
* ``--flag-name-gap``: the space between the flag and the country name
  displayed with ``showName`` (default: ``0.375em``).

.. code-block:: twig

    <twig:ea:Flag countryCode="JP" style="--flag-radius: 6px"/>

.. note::

    These styles are defined with ``style`` HTML attributes. If your
    `Content Security Policy`_ blocks them (because the ``style-src`` or
    ``style-src-attr`` directives don't include ``'unsafe-inline'``),
    flags are displayed without rounded corners and outline.

Icon
----

Renders the icon associated with the given name, using the icon set configured
in the backend (`FontAwesome icons`_ by default, or
:ref:`your own icon set <icon-customization>`):

.. code-block:: twig

    <twig:ea:Icon name="user"/>

    <twig:ea:Icon name="fa-solid fa-file-invoice"/>

Icons prefixed with ``internal:`` are SVG icons bundled with EasyAdmin and
render the same regardless of the configured icon set. They are useful when
overriding backend templates, to match the look of the default interface:

.. code-block:: twig

    <twig:ea:Icon name="internal:search"/>

By default, icons follow the size of the surrounding text, so you can also
resize them with the ``font-size`` of their parent element. Use the ``size``
prop to apply one of the icon sizes defined by the theme: ``sm`` (``16px``,
for icons inline with text), ``md`` (``20px``, for standalone controls) and
``lg`` (``24px``, for feature icons). These sizes are defined with the
``--icon-size-sm``, ``--icon-size-md`` and ``--icon-size-lg`` CSS variables
and they work with every icon set:

.. code-block:: twig

    <twig:ea:Icon name="internal:user" size="lg"/>

    <twig:ea:Icon name="filetypes:document" size="lg"/>

.. tip::

    FontAwesome size classes such as ``fa-2x`` only work with FontAwesome
    icons. Use the ``size`` prop instead to make your templates work with any
    icon set.

Input
-----

Renders an ``<input>`` element with the same look as the inputs of the
EasyAdmin forms. Extra attributes (``id``, ``class``, ``autocomplete``, etc.)
are added to the input element:

.. code-block:: twig

    <twig:ea:Input name="name" placeholder="Full name"/>

    <twig:ea:Input type="email" name="email" value="{{ customer.email }}" required/>

The ``type`` prop accepts any type of text input (``text``, ``email``,
``password``, ``number``, ``search``, ``url``, ``date``, etc.; default:
``text``). Use the ``size`` prop (``sm``, ``md`` or ``lg``) to change its
height. Inputs have the same height as the buttons of the same size, which is
useful to build toolbars and search forms:

.. code-block:: twig

    <form method="get" action="{{ path('admin_order_search') }}" class="d-flex gap-2">
        <twig:ea:Input type="search" name="query" size="sm" aria-label="Search orders"/>
        <twig:ea:Button type="submit" size="sm">Search</twig:ea:Button>
    </form>

These props change the state of the input:

* ``disabled``: the value can't be changed and it's not submitted;
* ``readonly``: the value can't be changed, but it's submitted. It's displayed
  as plain text, like the read-only fields of the EasyAdmin forms;
* ``required``: the form can't be submitted if the input is empty;
* ``invalid``: the input is displayed with the error style and gets the
  ``aria-invalid`` attribute.

Use the ``Field`` component to display a label, a help text and an error
message with the input.

.. _components-modal:

Modal
-----

Renders a modal window. Give it an ``id`` and open it from anywhere with a
``Modal:Trigger`` button whose ``target`` prop is a CSS selector pointing to
that modal (e.g. ``target="#delete-modal"``). Inside the modal, use the
``Modal:Close`` button to dismiss it:

.. code-block:: twig

    <twig:ea:Modal:Trigger target="#delete-modal" color="danger">Delete</twig:ea:Modal:Trigger>

    <twig:ea:Modal id="delete-modal" title="Delete this item?" description="This action cannot be undone.">
        <twig:block name="footer">
            <twig:ea:Modal:Close>Cancel</twig:ea:Modal:Close>
            <twig:ea:Button color="danger" variant="solid" data-bs-dismiss="modal">Delete</twig:ea:Button>
        </twig:block>
    </twig:ea:Modal>

``Modal:Trigger`` and ``Modal:Close`` wrap the ``ea:Button`` component, so
they accept all its props (``variant``, ``icon``, ``size``, etc.).

Instead of (or in addition to) the ``title`` and ``description`` props, you
can pass any custom markup in the ``body`` block, and add an optional header
above it with the ``header`` block. Use the ``size`` prop to change the default
``380px`` window width: ``sm`` is ``320px``, ``lg`` is ``512px`` and ``xl`` is
``800px``. The ``headerClass``, ``bodyClass`` and ``footerClass`` props add
custom CSS classes to each of those elements:

.. code-block:: twig

    <twig:ea:Modal id="details-modal" size="lg">
        <twig:block name="body">
            <p>Any markup you need goes here.</p>
        </twig:block>
        <twig:block name="footer">
            <twig:ea:Modal:Close>Close</twig:ea:Modal:Close>
        </twig:block>
    </twig:ea:Modal>

To use the :ref:`prose styles <design-prose>` in the modal contents, add
the ``ea-prose`` CSS class to an element inside the ``body`` block. Don't add
it with the ``bodyClass`` prop, because the modal body uses its own layout for
the title, the description and the contents.

For confirmation-style dialogs, display an icon at the top left of the window
with the ``icon`` prop, or stacked on top of the contents with ``topIcon``:

.. code-block:: twig

    <twig:ea:Modal id="warn-modal" topIcon="internal:circle-exclamation" title="Are you sure?">
        <twig:block name="footer">
            <twig:ea:Modal:Close>No</twig:ea:Modal:Close>
            <twig:ea:Button color="primary" data-bs-dismiss="modal">Yes</twig:ea:Button>
        </twig:block>
    </twig:ea:Modal>

NativeSelect
------------

Renders a native ``<select>`` element with the same look as the select fields
of the EasyAdmin forms (without the autocomplete feature). Pass the options in
the ``options`` prop as a map of values and labels, and the value of the
selected option in the ``value`` prop:

.. code-block:: twig

    <twig:ea:NativeSelect name="status" value="{{ product.status }}"
        placeholder="Select a status"
        options="{{ {draft: 'Draft', published: 'Published', archived: 'Archived'} }}"/>

The ``placeholder`` prop adds an empty option before the other options. When
the label of an option is a map, its key is rendered as an ``<optgroup>`` with
those options inside:

.. code-block:: twig

    <twig:ea:NativeSelect name="warehouse" options="{{ {
        Spain: {madrid: 'Madrid', valencia: 'Valencia'},
        France: {lyon: 'Lyon', lille: 'Lille'},
    } }}"/>

Values are compared as strings, so ``value="{{ 1 }}"`` selects the option
whose key is ``1``. Add the ``multiple`` attribute to select several options
and pass the selected values as a list:

.. code-block:: twig

    <twig:ea:NativeSelect name="tags[]" multiple value="{{ ['shoes', 'sale'] }}"
        options="{{ {shoes: 'Shoes', jackets: 'Jackets', sale: 'On sale'} }}"/>

The contents of the component are added after those options. Use them to write
``<option>`` elements with your own attributes:

.. code-block:: twig

    <twig:ea:NativeSelect name="carrier">
        <option value="ups">UPS</option>
        <option value="dhl" disabled>DHL (not available in your country)</option>
    </twig:ea:NativeSelect>

Like the ``Input`` component, it supports the ``disabled``, ``required`` and
``invalid`` props, and extra attributes are added to the ``<select>`` element.

Pagination
----------

Renders a pagination control with links to browse the pages of some results,
and an optional counter of the total number of results. Pass the current page
in the ``currentPage`` prop. Pass the URL pattern used to generate the page
links in ``urlPattern``, which must contain the ``{page}`` placeholder.
Finally, pass either the last page number in ``lastPage`` or the total number
of items and the page size in ``totalItems`` and ``pageSize``:

.. code-block:: twig

    <twig:ea:Pagination currentPage="{{ page }}" lastPage="{{ 20 }}" urlPattern="/products?page={page}"/>

    {# the last page is calculated automatically: ceil(1234 / 25) = 50 pages #}
    <twig:ea:Pagination currentPage="{{ page }}" totalItems="{{ 1234 }}" pageSize="{{ 25 }}" urlPattern="/products?page={page}"/>

Use ``size="sm"`` to render a smaller control and the ``radius`` prop
(``none``, ``sm``, ``md``, ``lg`` or ``full``) to change the border radius of
the page links; when ``radius`` is not set, they inherit the border radius of
your project. ``rangeSize`` sets how many page links are displayed around the
current page (default: ``3``) and ``rangeEdgeSize`` how many are displayed at
the first and last pages (default: ``1``). Labels are translated with the
``translationDomain`` prop (default: ``EasyAdminBundle``).

Several props toggle the elements displayed by the component:

.. code-block:: twig

    <twig:ea:Pagination currentPage="{{ page }}" lastPage="{{ 20 }}" urlPattern="/products?page={page}"
        showFirstLast
        showResultsCount="{{ false }}"
        showPageNumbers="{{ false }}"
        showPreviousNextLabels="{{ false }}"
    />

.. note::

    In templates rendered by EasyAdmin (e.g. when
    :ref:`overriding the index page <template-customization>`) you can pass the
    ``paginator`` object instead of all the above props:
    ``<twig:ea:Pagination paginator="{{ paginator }}"/>``. Both ways of configuring
    the component are mutually exclusive.

Radio
-----

Renders a radio button and its label with the same look as the radio buttons
of the EasyAdmin forms. Radio buttons with the same ``name`` belong to the
same group, so only one of them can be checked:

.. code-block:: twig

    <twig:ea:Radio name="plan" value="monthly" label="Monthly" checked/>
    <twig:ea:Radio name="plan" value="yearly">
        Yearly <strong>(save 20%)</strong>
    </twig:ea:Radio>

It works like the ``Checkbox`` component: it supports the same props, its
contents replace the ``label`` prop and extra attributes are added to the
``<input>`` element. Wrap the group with a ``Field`` component without the
``for`` prop to give a label to the whole group.

Sidebar
-------

Renders the navigation sidebar of the backend. It's a small set of composable
subcomponents inspired by the `shadcn/ui Sidebar`_ component, but simplified:
a header, a scrollable content area, groups of items and optional submenus.
EasyAdmin renders the :ref:`main menu <dashboard-menu>` with these components
automatically, so use them only when building a fully custom sidebar:

.. code-block:: twig

    <twig:ea:Sidebar>
        <twig:ea:Sidebar:Header>
            <a class="logo" href="/admin">ACME Corp.</a>
        </twig:ea:Sidebar:Header>

        <twig:ea:Sidebar:Content>
            {# pass 'label' to add a heading; a group without it renders only its items #}
            <twig:ea:Sidebar:Group label="Content">
                <twig:ea:Sidebar:Item label="Dashboard" href="/admin" icon="fa-home" active/>
                <twig:ea:Sidebar:Item label="Blog Posts" href="/admin/posts" icon="fa-newspaper"/>
            </twig:ea:Sidebar:Group>
        </twig:ea:Sidebar:Content>
    </twig:ea:Sidebar>

Groups also accept an ``icon`` prop, displayed before the group label. Items
accept the ``target`` and ``rel`` props to set those attributes on the
generated link, plus ``cssClass`` and ``htmlAttributes`` to add CSS classes and
arbitrary HTML attributes to the ``<a>``/``<button>`` element.

Items with a submenu are not clickable: they only expand/collapse their
submenu (rendered inline in the normal sidebar and as a flyout panel in the
compact icon-only sidebar). Add the ``keepOpen`` prop to render the submenu
always expanded and not collapsible. Pass the submenu contents via the
``submenu`` slot:

.. code-block:: twig

    <twig:ea:Sidebar:Item label="Settings" icon="fa-gear" hasSubmenu expanded>
        <twig:block name="submenu">
            <twig:ea:Sidebar:Submenu label="Settings">
                <twig:ea:Sidebar:Item label="General" href="/admin/settings"/>
                <twig:ea:Sidebar:Item label="Security" href="/admin/settings/security"/>
            </twig:ea:Sidebar:Submenu>
        </twig:block>
    </twig:ea:Sidebar:Item>

Items can display a badge (e.g. a counter) using the ``badge`` slot:

.. code-block:: twig

    <twig:ea:Sidebar:Item label="Orders" href="/admin/orders" icon="fa-cart-shopping">
        <twig:block name="badge">
            <twig:ea:Badge radius="full">7</twig:ea:Badge>
        </twig:block>
    </twig:ea:Sidebar:Item>

The optional footer is always anchored to the bottom of the screen: when the
menu is taller than the viewport, the menu items scroll underneath it. Use it
for important messages, notices, etc. (unlike the ``main_menu_after``
:ref:`template block <template-customization>`, which renders in the normal
flow right after the menu items). The footer grows with its contents, so keep
them short or make them scrollable yourself:

.. code-block:: twig

    <twig:ea:Sidebar:Footer>
        <twig:ea:Alert variant="warning">Scheduled maintenance at 22:00 UTC</twig:ea:Alert>
    </twig:ea:Sidebar:Footer>

In the default sidebar, add footer contents by overriding the ``sidebar_footer``
block in your dashboard templates.

The sidebar supports two widths: the default one and a
:ref:`compact mode <dashboard-configuration>` that only displays the item
icons. Users switch between them with the button displayed in the middle of
the sidebar edge (the main content width has a similar button on the other
side of the page), and the selected mode is persisted in the browser local
storage, unless you configure the mode with ``renderSidebarMinimized()``. In
compact mode,
hovering an item shows a tooltip with its label, hovering an item with a
submenu shows the submenu as a flyout panel, and the footer is hidden
(arbitrary contents can't fit in the icon rail).

Switch
------

Renders an accessible toggle switch, used to represent boolean values
(internally it's an ``<input type="checkbox">`` field, so you can use it in
your own forms). It's also what :doc:`BooleanField </fields/BooleanField>`
renders when displaying boolean values as switches:

.. code-block:: twig

    <twig:ea:Switch/>

    <twig:ea:Switch checked/>

    {# when submitting the form, this sends settings[newsletter]=yes #}
    <twig:ea:Switch name="settings[newsletter]" value="yes" checked/>

Use the ``id`` prop to wire an external ``<label for="...">`` element to the
switch, and the ``required`` prop to make it mandatory in your form.

By default, the checked state uses the primary color of the backend. Use the
``variant`` prop (``success``, ``warning`` or ``danger``) to change it, and
``size="sm"`` to render a smaller switch:

.. code-block:: twig

    <twig:ea:Switch variant="success" checked/>

    <twig:ea:Switch size="sm" disabled/>

.. tip::

    When the switch doesn't have a visible ``<label>`` element associated with
    it, pass the ``ariaLabel`` prop to keep it accessible to screen readers.

Tabs
----

Renders a bar of clickable tabs, like the one displayed on the ``new``,
``edit`` and ``detail`` pages of entities that define form tabs. The tab
contents are not part of the component: each item links to the ``id`` of one
of your own ``.tab-pane`` elements, which are shown and hidden as the user
selects the tabs:

.. code-block:: twig

    <twig:ea:Tabs>
        <twig:ea:Tabs:Item paneId="tab-general" label="General" active/>
        <twig:ea:Tabs:Item paneId="tab-contact" label="Contact" icon="fa-envelope"/>
    </twig:ea:Tabs>

    <div class="tab-content">
        <div class="tab-pane active" id="tab-general">...</div>
        <div class="tab-pane" id="tab-contact">...</div>
    </div>

Item labels are rendered as HTML and are not translated, so pass them already
translated. Use the ``errorCount`` prop to display a badge with the number of
form validation errors of the fields in that tab:

.. code-block:: twig

    <twig:ea:Tabs:Item paneId="tab-billing" label="{{ 'Billing'|trans }}" errorCount="{{ 3 }}"/>

.. note::

    In templates rendered by EasyAdmin (e.g. when overriding the form or the
    detail pages) you can pass the collection of :ref:`form tabs <form-tabs>`
    created with ``FormField::addTab()`` in the ``tabs`` prop, and the component
    renders one item per tab. Their labels are translated with the domain given
    in the ``translationDomain`` prop (default: ``messages``). This is what the
    ``crud/detail/tab_list`` template does:

    .. code-block:: twig

        <twig:ea:Tabs tabs="{{ field.getCustomOption('tabs') }}" translationDomain="{{ ea().i18n.translationDomain }}"/>

Textarea
--------

Renders a ``<textarea>`` element with the same look as the textareas of the
EasyAdmin forms. Pass its value in the ``value`` prop and use the ``rows``
prop to set its height:

.. code-block:: twig

    <twig:ea:Textarea name="description" rows="{{ 5 }}"
        value="{{ product.description }}"/>

You can also write the value as the contents of the component, which replace
the ``value`` prop. The whitespace around the contents is removed, so use the
``value`` prop to edit existing data without changing it:

.. code-block:: twig

    <twig:ea:Textarea name="message">
        Hi {{ customer.name }},
        your order is ready.
    </twig:ea:Textarea>

Inside the contents, the ``value`` variable is the prop of the component, not a
variable of your own template with the same name.

Like the ``Input`` component, it supports the ``placeholder``, ``disabled``,
``readonly``, ``required`` and ``invalid`` props, and extra attributes are
added to the ``<textarea>`` element.

.. _`Twig Components`: https://symfony.com/bundles/ux-twig-component/current/index.html
.. _`shadcn/ui Sidebar`: https://ui.shadcn.com/docs/components/base/sidebar
.. _`FontAwesome icons`: https://fontawesome.com/v6/search?m=free
.. _`ISO 3166-1 alpha-2`: https://en.wikipedia.org/wiki/ISO_3166-1_alpha-2
.. _`Content Security Policy`: https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP
