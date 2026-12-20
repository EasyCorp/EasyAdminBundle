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

    <twig:ea:Alert variant="warning" title="{{ alert_title }}" dismissible>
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

.. image:: images/components/action-menu.png
   :alt: An open menu with several actions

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

Add the ``csrfTokenId`` prop to protect those forms against `CSRF attacks`_.
The form then includes a hidden field called ``token`` with the value of
``csrf_token(csrfTokenId)``:

.. code-block:: twig

    <twig:ea:ActionMenu:ActionList:Item label="Archive" url="{{ archive_url }}"
        renderAsForm csrfTokenId="archive-order"/>

In the controller that handles the request, check the token with the same
ID. The token is sent in the ``token`` field (not in ``_token``), so if you
use the ``#[IsCsrfTokenValid]`` attribute, set its ``tokenKey`` option::

    // src/Controller/OrderController.php
    use App\Entity\Order;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\Routing\Attribute\Route;
    use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

    #[Route('/orders/{id}/archive', methods: ['POST'])]
    #[IsCsrfTokenValid('archive-order', tokenKey: 'token')]
    public function archive(Order $order): Response
    {
        // ...
    }

    // without the attribute, check the token manually:
    // $token = $request->getPayload()->getString('token');
    // $this->isCsrfTokenValid('archive-order', $token)

Use the ``color`` prop with the ``danger`` value to highlight destructive
actions, and the ``disabled`` prop to show an item that can't be used right
now. Disabled items have no URL and no form; users can't click on them and
keyboard navigation skips them:

.. code-block:: twig

    <twig:ea:ActionMenu:ActionList:Item label="Send reminder"
        url="{{ reminder_url }}" disabled="{{ invoice.isPaid }}"/>
    <twig:ea:ActionMenu:ActionList:Item label="Delete" icon="internal:delete"
        url="{{ delete_url }}" color="danger"
        renderAsForm csrfTokenId="delete-invoice"/>

By default, the menu is aligned to the start edge of its button (the left
edge in left-to-right languages). Add ``align="end"`` to the ``Overlay`` to
align it to the end edge, which is useful for buttons displayed at the end of
a table row or a toolbar. In both cases, if there isn't enough room, the menu
opens to the other side. The ``align`` prop of ``ActionList`` does the
same, but prefer the one of ``Overlay``; when any of them is ``end``, the menu
is aligned to the end edge:

.. code-block:: twig

    <twig:ea:ActionMenu:Overlay align="end">
        {# ... #}
    </twig:ea:ActionMenu:Overlay>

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

.. image:: images/components/alert.png
   :alt: Two dismissible alerts, one of them with a title and an icon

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

    <twig:ea:Alert variant="warning" icon="fa-triangle-exclamation" title="Disk space low" dismissible>
        The server is running out of disk space.
    </twig:ea:Alert>

The ``dismissible`` prop adds the button that closes the alert. Its label
for screen readers ("Close") is translated into the language of the backend.

The alerts use a different ``role`` depending on their variant. The
``danger``, ``error`` and ``warning`` alerts use ``role="alert"``, which
asks screen readers to announce changes immediately, even if that
interrupts the user. The other alerts use ``role="status"``, which asks
screen readers to announce changes politely, when the user is idle. These
announcements happen when an alert is added to the page or its contents
change; an alert that is already in the page when it loads might be read
as normal content. Add the ``role`` attribute to change the role:

.. code-block:: twig

    {# an important message that must be announced immediately #}
    <twig:ea:Alert variant="info" role="alert">
        Your session will expire in 2 minutes.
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

Avatar
------

.. image:: images/components/avatar.png
   :alt: Avatars of different sizes that display an image or the initials of a name

Renders the picture of a user, a company or any other entity. Pass the URL
of the image in the ``src`` prop and the name of the entity in the ``name``
prop:

.. code-block:: twig

    <twig:ea:Avatar src="{{ user.avatarUrl }}" name="{{ user.fullName }}"/>

When there is no image, the avatar displays the initials of the name (the
first letter of its first and last words; e.g. ``MN`` for *María José
Núñez*). When there is no name either, it displays a user icon. The avatar
also displays the initials when the image can't be loaded (e.g. when the file
was deleted), so you can always pass both props.

.. note::

    The initials are rendered below the image. EasyAdmin's JavaScript hides
    the images that can't be loaded and adds a background to the images that
    load, so the initials aren't visible through transparent areas (e.g. in
    company logos). Without that JavaScript, transparent areas show the
    initials, and Safari shows its broken image icon on top of them.

The other attributes that you pass to the component are added to its root
element. Add the ``image:`` prefix to add them to the ``<img>`` element
instead (e.g. images are loaded lazily by default):

.. code-block:: twig

    <twig:ea:Avatar src="{{ user.avatarUrl }}" name="{{ user.fullName }}"
        image:loading="eager"/>

Use the ``initials`` prop to display other text instead of the initials of
the name (use 1 or 2 characters; 3 narrow characters fit in the default and
large sizes) and the ``icon`` prop to display another icon when there's no
name:

.. code-block:: twig

    <twig:ea:Avatar name="Northwind Traders" initials="NWT"/>

    <twig:ea:Avatar icon="fa-building"/>

Choose the size with ``size`` (``sm``, ``md`` or ``lg``) and change the shape
with the ``radius`` prop. Avatars are round by default (``radius="full"``),
but less rounded corners work better for things that are not people:

.. code-block:: twig

    <twig:ea:Avatar name="{{ company.name }}" size="lg" radius="md"/>

Use the ``Avatar:Group`` component to display several overlapping avatars
(e.g. the members of a team). Its ``size`` prop changes the size of all its
avatars; if you don't set it, each avatar keeps its own size. The avatars can
also be wrapped in other elements (e.g. a link to each profile). To show how
many items are not displayed, add a last avatar with the number in its
``initials`` prop:

.. code-block:: twig

    {% set hidden_members = team.members|length - 4 %}
    <twig:ea:Avatar:Group size="sm" aria-label="Members of the team">
        {% for member in team.members|slice(0, 4) %}
            <twig:ea:Avatar src="{{ member.avatarUrl }}" name="{{ member.name }}"/>
        {% endfor %}
        {% if hidden_members > 0 %}
            <twig:ea:Avatar initials="+{{ hidden_members }}"
                name="{{ hidden_members }} more members"/>
        {% endif %}
    </twig:ea:Avatar:Group>

.. tip::

    The ``name`` is also what screen readers announce for the avatar. If you
    don't set it, screen readers ignore the avatar, so always set it when
    the avatar is the only place that tells who or what it is (like the
    avatar that counts the hidden members of a group, or an avatar that is
    the only content of a link).

.. _components-badge:

Badge
-----

.. image:: images/components/badge.png
   :alt: Badges in all the available colors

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

Set the ``href`` prop to render the badge as a link (e.g. to the list of
products with the same status):

.. code-block:: twig

    <twig:ea:Badge color="warning" href="{{ pending_orders_url }}">Pending</twig:ea:Badge>

Add the ``dismissible`` prop to display a button that removes the badge
(e.g. in a list of tags or applied filters). If the badge also has a
``href``, only its label is a link, because the dismiss button can't be
inside a link (link attributes like ``target``, ``rel``, ``aria-label`` and
``tabindex`` are applied to that link instead of the badge):

.. code-block:: twig

    <twig:ea:Badge variant="outline" dismissible data-tag-id="{{ tag.id }}">{{ tag.name }}</twig:ea:Badge>

When you click the dismiss button, the badge dispatches the
``ea.badge.dismiss`` event and then removes itself from the page. This event
bubbles, so you can listen to it on ``document``. The badge is available in
``event.target`` and ``event.detail.badge``. Call ``preventDefault()`` on the
event to keep the badge (e.g. to remove it only after the server confirms
the change):

.. code-block:: javascript

    document.addEventListener('ea.badge.dismiss', (event) => {
        const badge = event.target;
        if (!badge.dataset.tagId) {
            return;
        }

        // keep the badge until the server removes the tag
        event.preventDefault();
        fetch(`/admin/tags/${badge.dataset.tagId}`, { method: 'DELETE' })
            .then((response) => {
                if (response.ok) {
                    badge.remove();
                }
            });
    });

The contents of the badge can include other elements, like images (e.g.
avatars) or the ``Flag`` component. They are resized to the height of the
badge:

.. code-block:: twig

    <twig:ea:Badge variant="outline">
        <img src="{{ user.avatarUrl }}" alt=""> {{ user.name }}
    </twig:ea:Badge>

    <twig:ea:Badge variant="outline"><twig:ea:Flag countryCode="JP"/> Japan</twig:ea:Badge>

Breadcrumb
----------

.. image:: images/components/breadcrumb.png
   :alt: A breadcrumb with three levels

Renders a navigation trail that shows where the current page sits in the
backend (e.g. in the header of a custom page). Add one ``Breadcrumb:Item``
per level and mark the last one with the ``active`` prop:

.. code-block:: twig

    <twig:ea:Breadcrumb>
        <twig:ea:Breadcrumb:Item href="{{ path('admin') }}" icon="internal:home">
            Dashboard
        </twig:ea:Breadcrumb:Item>
        <twig:ea:Breadcrumb:Item href="{{ path('admin_product_index') }}">
            Products
        </twig:ea:Breadcrumb:Item>
        <twig:ea:Breadcrumb:Item active>{{ product.name }}</twig:ea:Breadcrumb:Item>
    </twig:ea:Breadcrumb>

Items with an ``href`` are rendered as links. Items without it are rendered
as plain text, which is useful for levels that group other pages but don't
have a page of their own. The ``active`` item is always rendered as plain
text (even if it has an ``href``) and screen readers announce it as the
current page.

The other attributes that you pass to an item are added to its ``<li>``
element. Add the ``link:`` prefix to add them to the link instead:

.. code-block:: twig

    <twig:ea:Breadcrumb:Item href="{{ path('admin_product_index') }}"
        link:data-turbo-frame="_top">
        Products
    </twig:ea:Breadcrumb:Item>

You can also render the items in a loop:

.. code-block:: twig

    <twig:ea:Breadcrumb>
        {% for item in items %}
            <twig:ea:Breadcrumb:Item href="{{ item.url }}" active="{{ loop.last }}">
                {{ item.label }}
            </twig:ea:Breadcrumb:Item>
        {% endfor %}
    </twig:ea:Breadcrumb>

The symbol between the items is a chevron, which points to the other side
in right-to-left languages. Use ``separator="slash"`` to display a slash
instead.

When the trail doesn't fit in one line, the levels after the first one are
replaced by an ellipsis button. Only the levels needed to make room are
hidden, and the first level and the last one are always visible. Clicking the
button displays the full trail, which can then wrap to several lines. The
trail also wraps when JavaScript is disabled, or when the first and last
levels don't fit together in one line.

If you don't want to render all the levels of a deep trail, replace some of
them with a ``Breadcrumb:Ellipsis`` item. It displays an ellipsis that is not
clickable and that screen readers announce as more levels. Trails that
include it are never collapsed automatically:

.. code-block:: twig

    <twig:ea:Breadcrumb separator="slash">
        <twig:ea:Breadcrumb:Item href="/admin">Dashboard</twig:ea:Breadcrumb:Item>
        <twig:ea:Breadcrumb:Ellipsis/>
        <twig:ea:Breadcrumb:Item active>Edit product</twig:ea:Breadcrumb:Item>
    </twig:ea:Breadcrumb>

The ``<nav>`` element of the breadcrumb has a translated ``aria-label``
(``Breadcrumb`` in English). Add your own ``aria-label`` attribute to change
it (e.g. when a page displays more than one breadcrumb).

When an item displays only an icon, put its label inside a visually hidden
element, so screen readers can still announce the level:

.. code-block:: twig

    <twig:ea:Breadcrumb:Item href="{{ path('admin') }}" icon="internal:home">
        <span class="visually-hidden">Dashboard</span>
    </twig:ea:Breadcrumb:Item>

The extra HTML attributes that you pass to ``Breadcrumb:Item`` and
``Breadcrumb:Ellipsis`` are added to their ``<li>`` element, not to the
link. This lets you hide a level and its separator together (e.g.
``class="d-none d-md-flex"`` to hide a level on small screens).

Don't hide the first level this way. Each separator belongs to the level
that follows it, so the trail would start with a separator.

Button
------

.. image:: images/easyadmin-buttons-light-mode.png
   :alt: Buttons in all the available colors

Renders a button as a ``<button>``, ``<a>`` or ``<form>`` element, with
optional icons and a label:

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

The ``icon`` prop displays an icon before the label and the ``endIcon`` prop
displays an icon after it. You can use both in the same button:

.. code-block:: twig

    <twig:ea:Button endIcon="fa-arrow-right">Next step</twig:ea:Button>

    <twig:ea:Button icon="fa-download" endIcon="fa-chevron-down">Export</twig:ea:Button>

Add the ``disabled`` prop to render a button that can't be clicked. When the
button is a link, it's rendered without its ``href`` attribute:

.. code-block:: twig

    <twig:ea:Button color="primary" disabled="{{ not order.isEditable }}">
        Save changes
    </twig:ea:Button>

Add the ``loading`` prop to tell that an action is running. The button shows
a spinner in place of its ``icon`` (or before the label when it has no icon),
it can't be clicked and it gets the ``aria-busy="true"`` attribute:

.. code-block:: twig

    <twig:ea:Button color="primary" icon="fa-check" loading="{{ isSaving }}">
        Save changes
    </twig:ea:Button>

Other props are ``size`` (``sm``, ``md`` or ``lg``) and ``isBlock`` (to take
all the available width).

ButtonGroup
-----------

.. image:: images/components/button-group.png
   :alt: Two groups of buttons

Joins related buttons into a single control, such as the "previous" and
"next" buttons of a list or a section of a toolbar. Only the outer corners
of the group are rounded and the borders of the buttons don't double:

.. code-block:: twig

    <twig:ea:ButtonGroup aria-label="Pagination">
        <twig:ea:Button type="button">Previous</twig:ea:Button>
        <twig:ea:Button type="button">Next</twig:ea:Button>
    </twig:ea:ButtonGroup>

Use the ``aria-label`` attribute to set the name that screen readers announce
for the group. The group works with all the button variants and colors, and
with buttons rendered as links (``href`` prop) or forms (``action`` prop).
Hidden buttons (``hidden`` attribute or ``d-none`` class) are skipped when
rounding the corners. This doesn't work with responsive display classes (e.g.
``d-none d-md-inline-flex``), because the group can't detect if the button is
visible at each screen size. Set the ``orientation`` prop to ``vertical`` (or
to the ``Orientation::Vertical`` case of the
``EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation`` enum)
to stack the buttons from top to bottom.

Use the ``ButtonGroup:Text`` sub-component to join a text that can't be
clicked (e.g. the current page) to the buttons. Give it the same ``size`` as
the buttons of the group:

.. code-block:: twig

    <twig:ea:ButtonGroup aria-label="Zoom">
        <twig:ea:Button size="sm" type="button" aria-label="Zoom out">-</twig:ea:Button>
        <twig:ea:ButtonGroup:Text size="sm">100%</twig:ea:ButtonGroup:Text>
        <twig:ea:Button size="sm" type="button" aria-label="Zoom in">+</twig:ea:Button>
    </twig:ea:ButtonGroup>

To build a toolbar, nest several groups inside another group. A group that
contains other groups displays its contents with a small space between them
instead of joining them.

Checkbox
--------

.. image:: images/components/checkbox.png
   :alt: A checked checkbox and an unchecked one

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

Code
----

.. image:: images/components/code.png
   :alt: A command displayed inline with the text

Renders a short piece of code inline with the text, such as an ID, a
command, a file path or a config value:

.. code-block:: twig

    <p>Run <twig:ea:Code>php bin/console cache:clear</twig:ea:Code> after
    changing the configuration.</p>

EasyAdmin doesn't highlight the syntax of the code. The ``language`` prop
adds a ``language-*`` CSS class and a ``data-language`` attribute to the
``<code>`` element, which is what highlighters like Prism and highlight.js
look for, so you can use the syntax highlighter of your application.

The ``size`` prop (``sm``, ``md`` or ``lg``) changes the size of the text. To
display snippets of several lines, use the `CodeBlock`_ component.

CodeBlock
---------

.. image:: images/components/code-block.png
   :alt: A block of PHP code

Renders a block of code for snippets of several lines. Long lines scroll
horizontally; add the ``wrap`` prop to break them into several lines instead:

.. code-block:: twig

    <twig:ea:CodeBlock>
    $ composer require easycorp/easyadmin-bundle
    $ php bin/console make:admin:dashboard
    </twig:ea:CodeBlock>

    <twig:ea:CodeBlock wrap>{{ product.description }}</twig:ea:CodeBlock>

The block displays the new lines and the indentation of its contents as
you write them. That's why the code of the previous example starts at the
beginning of each line, even if the rest of your template is indented. The
only exception is the whitespace before the first character: the component
tag removes it, so the first line of the code can't be indented. Write the
closing tag at the beginning of a line too; otherwise, its indentation adds
an empty line at the end of the block.

As usual in Twig, the variables printed inside the component are escaped,
so HTML code is displayed as text and its whitespace is kept exactly:

.. code-block:: twig

    {% set link = '<a href="/admin">Back to the dashboard</a>' %}
    <twig:ea:CodeBlock language="html">{{ link }}</twig:ea:CodeBlock>

However, the text written directly inside the component is part of the
template, so Twig doesn't escape it and the browser renders its HTML tags.
Wrap that code in the ``apply escape`` tag to display it as text, and in the
``verbatim`` tag if it contains Twig syntax that must not run. Writing the
code right after these tags also keeps the indentation of its first line:

.. code-block:: twig

    <twig:ea:CodeBlock>{% apply escape %}{% verbatim %}    <a href="{{ path('admin') }}">
            Back to the dashboard
        </a>
    {% endverbatim %}{% endapply %}</twig:ea:CodeBlock>

The ``language`` prop works as in the `Code`_ component: it adds the CSS class
and the attribute that syntax highlighters look for to the ``<code>`` element.
The ``size`` prop (``sm``, ``md`` or ``lg``) changes the size of the text and
the padding of the block.

The other attributes that you pass to the component are added to the ``<div>``
element that wraps the block. Add the ``pre:`` prefix to add them to the
``<pre>`` element instead (e.g. ``pre:class="line-numbers"``).

Code blocks that scroll horizontally can receive keyboard focus, so
keyboard users can scroll them. If the block is long or important, give it
a name with the ``aria-label`` or ``aria-labelledby`` attribute; the
component then adds ``role="region"`` so screen readers announce it.

CopyButton
----------

.. image:: images/components/copy-button.png
   :alt: Three buttons that copy different values

Renders a button that copies a text to the clipboard. Pass the text in the
``value`` prop:

.. code-block:: twig

    <twig:ea:CopyButton value="{{ order.number }}"/>

After copying, the button displays a check icon for two seconds, and screen
readers announce "Copied". Use the ``copiedLabel`` prop to change that
message. If the browser doesn't allow copying the text or there's nothing to
copy (e.g. the value is empty), the button displays an error icon instead,
and screen readers announce "Couldn't copy" (change it with the
``failedLabel`` prop).

Without contents, the button only displays an icon. Its accessible name is
"Copy", so use the ``aria-label`` attribute to describe what it copies. The
contents of the component are displayed as a visible label instead:

.. code-block:: twig

    <twig:ea:CopyButton value="{{ apiKey }}"
        aria-label="{{ 'Copy API key'|trans }}"/>

    <twig:ea:CopyButton value="{{ invoiceUrl }}">
        Copy invoice link
    </twig:ea:CopyButton>

To copy the contents of another element, pass its CSS selector in the
``target`` prop. Form fields (``<input>``, ``<textarea>`` and ``<select>``)
copy their value and other elements copy their text as displayed on the page
(for example, ``<pre>`` elements keep their spaces and new lines). The button
always copies the current contents:

.. code-block:: twig

    <input type="text" id="api-key" value="{{ apiKey }}" readonly>
    <twig:ea:CopyButton target="#api-key" aria-label="{{ 'Copy API key'|trans }}"/>

This component wraps the ``ea:Button`` component, so it accepts all its props
(``color``, ``variant``, ``size``, etc.). Use the ``icon`` prop to display
another icon before copying.

.. tip::

    The button copies the text with the Clipboard API of the browser,
    which only works in secure contexts (HTTPS and ``localhost``). On other
    sites, it uses an older copy command that works in most browsers. After
    copying, the button dispatches the ``ea.copy-button.copied`` JavaScript
    event. If the text can't be copied, it dispatches the
    ``ea.copy-button.failed`` event instead (read the
    :doc:`events docs </events>`).

DescriptionList
---------------

.. image:: images/components/description-list.png
   :alt: The details of an order displayed as labels and values

Renders a list of labels and values, like the details of an order or a
user. It looks like the contents of the ``detail`` page of your backend. Add
each label and value with the ``Item`` subcomponent:

.. code-block:: twig

    <twig:ea:DescriptionList>
        <twig:ea:DescriptionList:Item label="Order number">
            {{ order.number }}
        </twig:ea:DescriptionList:Item>
        <twig:ea:DescriptionList:Item label="Customer">
            {{ order.customer.fullName }}
        </twig:ea:DescriptionList:Item>
    </twig:ea:DescriptionList>

The value of an item can contain any HTML contents or other components. When
the value is empty, the item displays the same placeholder that the
``detail`` page displays for ``null`` values. The ``label`` prop accepts a
string or a translatable object (e.g. created with the ``t()`` function) and
it's escaped; use the ``label`` block when the label needs HTML contents:

.. code-block:: twig

    <twig:ea:DescriptionList:Item>
        <twig:block name="label">
            <twig:ea:Icon name="fa-solid fa-truck"/> Shipping
        </twig:block>
        <twig:ea:Badge color="success">Delivered</twig:ea:Badge>
    </twig:ea:DescriptionList:Item>

By default, labels are displayed next to their values. When the list is
narrow (on small screens, but also inside a small card) labels are displayed
above their values. Set the ``orientation`` prop to ``vertical`` to always
display them above. Use the ``size`` prop (``sm``, ``md`` or ``lg``) to change
the space between rows and add the ``divided`` prop to display a line between
rows:

.. code-block:: twig

    <twig:ea:DescriptionList orientation="vertical" size="sm" divided>
        {# ... #}
    </twig:ea:DescriptionList>

The ``orientation`` and ``size`` props also accept a case of the
``Orientation`` and ``Size`` enums (defined in the
``EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option`` namespace).

Field
-----

.. image:: images/components/field.png
   :alt: Two form fields, one of them with an error message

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

.. image:: images/components/flag.png
   :alt: The flags of five countries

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

.. image:: images/components/icon.png
   :alt: The same icon in three sizes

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

Icons are decorative by default: they include the ``aria-hidden="true"``
attribute, so screen readers ignore them. This is correct when the text
next to the icon already says the same thing. When the icon is the only
way to know something (for example, a warning icon in a table cell), use
the ``label`` prop to give it a name. The icon then gets ``role="img"``
and an ``aria-label`` attribute with that text:

.. code-block:: twig

    <twig:ea:Icon name="internal:circle-exclamation"
        label="{{ 'This invoice is overdue'|trans }}"/>

When the icon is the only content of a link or a button, add the
``aria-label`` attribute to the link or button instead, and keep the icon
decorative:

.. code-block:: twig

    <a href="{{ invoice_url }}" aria-label="{{ 'Download invoice'|trans }}">
        <twig:ea:Icon name="internal:download"/>
    </a>

Input
-----

.. image:: images/components/input.png
   :alt: Several types of inputs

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

Kbd
---

.. image:: images/components/kbd.png
   :alt: A sentence that includes two keys

Renders a key of the keyboard. Use it in help texts, menus and buttons to
show which key to press:

.. code-block:: twig

    Press <twig:ea:Kbd>Enter</twig:ea:Kbd> to save the changes.

When a shortcut needs several keys pressed at the same time, wrap them with
the ``Kbd:Group`` component, which renders a ``<kbd>`` element that
contains the ``<kbd>`` elements of each key (this is how HTML marks up key
combinations). Add the text between the keys (e.g. ``+``) yourself:

.. code-block:: twig

    <twig:ea:Kbd:Group>
        <twig:ea:Kbd>Ctrl</twig:ea:Kbd> + <twig:ea:Kbd>K</twig:ea:Kbd>
    </twig:ea:Kbd:Group>

Screen readers may skip symbols like ``⌘`` or read them wrong. When a key
displays a symbol or an icon, hide it from screen readers and add the name
of the key as a visually hidden text:

.. code-block:: twig

    <twig:ea:Kbd:Group>
        <twig:ea:Kbd>
            <span aria-hidden="true">⌘</span>
            <span class="visually-hidden">Command</span>
        </twig:ea:Kbd>
        <twig:ea:Kbd>K</twig:ea:Kbd>
    </twig:ea:Kbd:Group>

Use ``size="sm"`` to render smaller keys next to small text, such as the help
messages of form fields:

.. code-block:: twig

    <twig:ea:Kbd size="sm">Tab</twig:ea:Kbd>

The colors of the keys are based on the color of the text around them, so
they work inside colored buttons and secondary texts without any change.
Override the ``--kbd-bg``, ``--kbd-border-color`` and ``--kbd-color`` CSS
variables to change them.

List
----

.. image:: images/components/list.png
   :alt: A list of people with their image, email, role and actions

Renders a list of rows, each with an optional image or icon, a title, a
description and some actions at the end. It's useful for team members,
settings pages, notifications, etc. Use ``List:Item`` for each row:

.. code-block:: twig

    <twig:ea:List>
        {% for user in team.members %}
            <twig:ea:List:Item
                title="{{ user.name }}"
                description="{{ user.email }}"
            >
                <twig:block name="media">
                    <img src="{{ user.avatarUrl }}" alt="" class="rounded-circle">
                </twig:block>
                <twig:block name="actions">
                    <twig:ea:Badge>{{ user.role }}</twig:ea:Badge>
                </twig:block>
            </twig:ea:List:Item>
        {% endfor %}
    </twig:ea:List>

The ``title`` and ``description`` props are escaped and they also accept
translatable objects (e.g. ``t('user.role')``). To add HTML contents, use
the ``title`` and ``description`` blocks instead. Any other contents of
the item are displayed below the description.

Images added directly to the ``media`` block (or wrapped only in a link) are
resized to match the size of the list. Images inside other elements, such as
``<picture>``, keep their original size, so you must resize them yourself. If
you only need an icon, use the ``icon`` prop instead of the ``media`` block:

.. code-block:: twig

    <twig:ea:List:Item icon="fa-solid fa-key" title="Passkeys">
        <twig:block name="description">
            Sign in with your fingerprint. <a href="...">Learn more</a>
        </twig:block>
        <twig:block name="actions">
            <twig:ea:Button size="sm">Add passkey</twig:ea:Button>
        </twig:block>
    </twig:ea:List:Item>

The ``variant`` prop of the list changes the style of all its items:
``plain`` (the default style, with no background), ``outline`` (each item
is displayed inside a box with a border) and ``muted`` (each item has a
soft background). In the ``plain`` variant, add the ``divided`` prop to
display a line between the items. Use the ``size`` prop to make items more
compact (``sm``) or larger (``lg``):

.. code-block:: twig

    <twig:ea:List divided size="sm">
        {# ... #}
    </twig:ea:List>

Add the ``href`` prop to an item to make the whole row clickable. The title
is rendered as a link, so the item must have a title. Buttons, switches
and other elements in the ``actions`` block stay clickable on their own:

.. code-block:: twig

    <twig:ea:List variant="outline">
        {% for notification in notifications %}
            <twig:ea:List:Item
                href="{{ notification.url }}"
                icon="fa-solid fa-bell"
                title="{{ notification.title }}"
                description="{{ notification.summary }}"
            >
                <twig:block name="actions">
                    <twig:ea:Button
                        variant="ghost"
                        size="sm"
                        icon="fa-solid fa-check"
                        aria-label="{{ 'Mark as read'|trans }}"
                    />
                </twig:block>
            </twig:ea:List:Item>
        {% endfor %}
    </twig:ea:List>

Extra HTML attributes (``class``, ``id``, ``data-*``, etc.) are added to
the ``<li>`` element of the item, not to its link. When the item has an
``href``, don't add other links to its ``title`` block, because a link
inside another link is not valid HTML.

.. _components-modal:

Modal
-----

.. image:: images/components/modal.png
   :alt: A modal window that asks for confirmation to delete a customer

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

.. image:: images/components/native-select.png
   :alt: A select element with a selected option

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

PageHeader
----------

.. image:: images/components/page-header.png
   :alt: A page header with a title, a description and two actions

Renders the header displayed at the top of a page: a title, an optional
description below it and the page actions at the end. On small screens, the
actions are displayed below the title:

.. code-block:: twig

    <twig:ea:PageHeader title="Monthly sales report" description="Revenue, orders and refunds of the last 30 days.">
        <twig:block name="actions">
            <twig:ea:Button icon="internal:download">Export to CSV</twig:ea:Button>
            <twig:ea:Button color="primary">Send by email</twig:ea:Button>
        </twig:block>
    </twig:ea:PageHeader>

Use the ``icon`` prop to display a decorative icon before the title
(e.g. ``icon="internal:user"``).

The ``title`` and ``description`` props are displayed as plain text. To
display HTML contents or other components, use the ``title`` and
``description`` blocks instead. When one of these blocks renders nothing
(e.g. because of an ``{% if %}`` condition), the component displays the
value of the prop instead. Call ``parent()`` inside the block to keep the
value of the prop and add contents around it:

.. code-block:: twig

    <twig:ea:PageHeader title="{{ customer.name }}">
        <twig:block name="title"><small>#{{ customer.id }}</small> {{ parent() }}</twig:block>
    </twig:ea:PageHeader>

The component has other blocks to place contents around the title. They
are displayed in this order:

* ``context``: above everything else (e.g. a breadcrumb, a link to the
  parent page or a short text above the title);
* ``media``: at the start of the title, the description and the metadata
  (e.g. an avatar or a logo);
* ``title_end``: next to the title (e.g. badges with the status of the
  item). It's displayed outside the heading element, so these contents are
  not part of the title of the page;
* ``metadata``: a row of secondary details below the description (e.g.
  dates, the author or an ID);
* ``actions``: at the end of the header (e.g. buttons, a search form or
  filters);
* the contents of the component: below everything else, using the whole
  width of the header (e.g. tabs or filters).

.. code-block:: twig

    <twig:ea:PageHeader title="{{ customer.name }}" description="{{ customer.email }}">
        <twig:block name="context">
            <a href="{{ path('admin_customer_index') }}">Customers</a>
        </twig:block>
        <twig:block name="media">
            <img src="{{ customer.avatarUrl }}" alt="">
        </twig:block>
        <twig:block name="title_end">
            <twig:ea:Badge color="success">Active</twig:ea:Badge>
            <twig:ea:Badge color="warning">VIP</twig:ea:Badge>
        </twig:block>
        <twig:block name="metadata">
            <span>Customer #{{ customer.id }}</span>
            <span>Member since {{ customer.createdAt|date('Y') }}</span>
        </twig:block>
        <twig:block name="actions">
            <twig:ea:Button icon="internal:edit">Edit</twig:ea:Button>
        </twig:block>

        <twig:ea:Tabs>
            <twig:ea:Tabs:Item paneId="customer-orders" label="Orders" active/>
            <twig:ea:Tabs:Item paneId="customer-addresses" label="Addresses"/>
        </twig:ea:Tabs>
    </twig:ea:PageHeader>

.. image:: images/components/page-header-complex.png
   :alt: A page header that uses all the blocks: context, media, title_end, metadata and actions

    <div class="tab-content">
        <div class="tab-pane active" id="customer-orders">...</div>
        <div class="tab-pane" id="customer-addresses">...</div>
    </div>

Images placed in the ``media`` block, also inside a link or a
``<picture>`` element, are displayed at most 56 pixels wide and high. Images
rendered by other components keep their own size.

Attributes that start with the name of a part of the header followed by a
colon are added to the HTML element of that part instead of the root
element. The parts are ``context``, ``media``, ``title``, ``title_end``,
``description``, ``metadata``, ``actions``, ``content`` and ``icon`` (e.g.
``title:id="customer-title"`` or ``metadata:class="small"``).

The title is rendered as an ``<h1>`` element. If the page already has a main
heading, use the ``headingLevel`` prop (from ``1`` to ``6``) to render
another level (e.g. ``headingLevel="{{ 2 }}"``).

The ``title`` and ``description`` props also accept translatable objects
(e.g. ``title="{{ t('sales_report.title') }}"``).

The component doesn't add any spacing around it. In
:ref:`custom admin pages <content-page-template>`, render it inside the
``content_header`` block. This block replaces the default title and actions
of the page, and its container already adds the same spacing as the header
of the built-in pages. Keep the ``content_title`` block too, because the
layout uses it as the ``<title>`` of the browser tab, and pass its contents
to the ``title`` prop so you don't repeat the title:

.. code-block:: twig

    {# templates/admin/sales_report.html.twig #}
    {% extends '@EasyAdmin/page/content.html.twig' %}

    {% block content_title %}Monthly sales report{% endblock %}

    {% block content_header %}
        <twig:ea:PageHeader title="{{ block('content_title') }}" description="Revenue, orders and refunds of the last 30 days.">
            <twig:block name="actions">
                <twig:ea:Button href="{{ path('admin_sales_export') }}">Export to CSV</twig:ea:Button>
            </twig:block>
        </twig:ea:PageHeader>
    {% endblock %}

    {% block main %}
        {# ... the contents of the page #}
    {% endblock %}

Don't render the component inside the ``main`` block (the layout would
still display its own empty ``<h1>`` title above it) or inside the
``content_title`` block (that block is already rendered inside an
``<h1>`` element).

Pagination
----------

.. image:: images/components/pagination.png
   :alt: The links to browse the pages of some results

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

Choose the size of the control with ``size`` (``sm``, ``md`` or ``lg``; the
default is ``md``) and the border radius of the page links with ``radius``
(``none``, ``sm``, ``md``, ``lg`` or ``full``). Both props also accept the
cases of the ``Size`` and ``Radius`` enums. When ``radius`` is not set, the
page links inherit the border radius of your project. ``rangeSize`` sets
how many page links are displayed on each side of the current page and
``rangeEdgeSize`` how many are displayed at the first and last pages. Their
defaults are ``3`` and ``1``; when passing a ``paginator`` object (see the
note below), they default to the values configured in that paginator.
Labels are translated with the ``translationDomain`` prop (default:
``EasyAdminBundle``).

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

.. image:: images/components/radio.png
   :alt: Two radio buttons, the first one selected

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

Rating
------

.. image:: images/components/rating.png
   :alt: The scores of four products displayed as stars

Displays a score as a row of stars (e.g. the reviews of a product). Pass the
score in the ``value`` prop. It can have decimals: the last star is filled
partially:

.. code-block:: twig

    <twig:ea:Rating value="{{ product.averageRating }}"/>

    {# use 'max' to change the number of stars (default: 5) #}
    <twig:ea:Rating value="{{ 7.5 }}" max="{{ 10 }}"/>

Screen readers announce the score as text (e.g. "3.5 out of 5"). Add the
``aria-label`` attribute to change that text.

Use the ``size`` prop (``sm``, ``md`` or ``lg``) to change the size of the
stars. Stars are yellow by default and empty stars are drawn as outlines.
Use the ``color`` prop (``primary``, ``success``, ``warning``, ``danger`` or
``info``) to change the color of the stars. To use any other color, set the
``--rating-filled-color`` CSS variable in a CSS class and add that class to
the component:

.. code-block:: twig

    {# in your CSS: .rating-brand { --rating-filled-color: #e11d48; } #}
    <twig:ea:Rating value="{{ 4 }}" class="rating-brand"/>

When you set the ``name`` prop, the component renders a form field to pick a
score instead. Each star is a native radio button, so it works without
JavaScript, users can change the score with the keyboard arrows, and the
form sends the value of the selected star (from ``1`` to ``max``):

.. code-block:: twig

    {# if users don't change the score, the form sends review[score]=4 #}
    <twig:ea:Rating name="review[score]" value="{{ 4 }}" aria-label="Your score"/>

    <twig:ea:Rating name="review[delivery]" aria-label="Rate the delivery" required/>

    <twig:ea:Rating name="review[support]" value="{{ 2 }}" disabled/>

Screen readers announce the field with the generic "Rating" text. Add the
``aria-label`` attribute to change that text (it's not displayed).
Add the ``required`` prop to make it mandatory in your form and the
``disabled`` prop to disable it. As with any other disabled field, the form
doesn't send its value. To display a score that users can't change, don't
set the ``name`` prop.

Separator
---------

.. image:: images/components/separator.png
   :alt: A separator with a label between two buttons

Renders a line that separates two blocks of contents. Separators don't add
any spacing around them; use a CSS class for that:

.. code-block:: twig

    <twig:ea:Separator class="my-3"/>

Use the ``orientation`` prop to render a vertical line (e.g. between the links
of a toolbar). It accepts the ``'horizontal'`` and ``'vertical'`` strings or a
case of the ``Orientation`` enum. Inside a flex container, vertical separators
are as tall as the container; elsewhere, they are as tall as the text around
them:

.. code-block:: twig

    <div class="d-flex gap-3">
        <a href="...">Profile</a>
        <twig:ea:Separator orientation="vertical"/>
        <a href="...">Security</a>
    </div>

The contents of the component are displayed as a label in the middle of the
line:

.. code-block:: twig

    <twig:ea:Separator>or</twig:ea:Separator>

.. tip::

    Separators are decorative by default, so screen readers ignore the line
    (they still read its label as plain text). If the line splits contents
    that are not related, add ``decorative="{{ false }}"`` to announce it as
    a separator. Its name is its label or your own ``aria-label`` attribute,
    which is ignored in decorative separators.

Sidebar
-------

.. image:: images/components/sidebar.png
   :alt: A group of sidebar items, one of them with an open submenu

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

Slider
------

.. image:: images/components/slider.png
   :alt: A slider with a label and its current value

Renders a slider to select a number inside a range (internally it's an
``<input type="range">`` field, so you can use it in your own forms). The
range is ``0`` to ``100`` by default; use the ``min``, ``max`` and ``step``
props to change it:

.. code-block:: twig

    <twig:ea:Slider name="volume" value="{{ 40 }}"/>

    {# values: 0, 5, 10, ..., 50 #}
    <twig:ea:Slider name="discount" value="{{ 15 }}"
        min="{{ 0 }}" max="{{ 50 }}" step="{{ 5 }}"/>

Set the ``valueDisplay`` prop to ``inline`` (default: ``none``) to display the
current value next to the slider. The value is updated while users move the
slider:

.. code-block:: twig

    <label for="stock-alert">Low stock alert</label>
    <twig:ea:Slider id="stock-alert" name="stock_alert" value="{{ 25 }}"
        valueDisplay="inline"/>

The other attributes that you pass to the component (``id``, ``class``,
``data-*``, etc.) are added to the ``<input>`` element. Add the ``root:``
prefix to add them to the element that wraps the whole slider instead (e.g.
``root:class="mb-3"``).

By default, the filled part of the track uses the primary color of the
backend. Use the ``color`` prop (``primary``, ``success``, ``warning``,
``danger`` or ``info``, or a case of the ``Color`` enum) to change it, the
``size`` prop (``sm``, ``md`` or ``lg``) to change its size, and the
``disabled`` prop to disable it:

.. code-block:: twig

    <twig:ea:Slider color="danger" size="lg" value="{{ 90 }}"/>

    <twig:ea:Slider size="sm" disabled/>

Set the ``orientation`` prop to ``vertical`` to display the slider
vertically, with the lowest value at the bottom. Vertical sliders are
``10rem`` tall by default; change it with the ``--ea-slider-length`` CSS
property of the ``<input>`` element:

.. code-block:: twig

    <twig:ea:Slider orientation="vertical" aria-label="Volume" value="{{ 40 }}"/>

.. tip::

    When the slider doesn't have a visible ``<label>`` element associated with
    it, add the ``aria-label`` attribute to keep it accessible to screen
    readers (e.g. ``aria-label="{{ 'Volume'|trans }}"``).

.. note::

    The filled part of the track and the displayed value are updated with
    JavaScript when users move the slider. If you change the value of the
    slider with your own JavaScript code, dispatch a bubbling ``input`` or
    ``change`` event on the ``<input>`` element afterwards to update them
    (the listeners are added to the ``document``, so the event must bubble):

    .. code-block:: javascript

        slider.value = 75;
        slider.dispatchEvent(new Event('input', { bubbles: true }));

Spinner
-------

.. image:: images/components/spinner.webp
   :alt: The five variants of the spinner

Renders an animated ring to show that something is loading. It includes a
visually hidden "Loading" text for screen readers (translated to the language
of the backend). Use the ``label`` prop to change that text (e.g. to describe
what is loading):

.. code-block:: twig

    <twig:ea:Spinner/>

    <twig:ea:Spinner label="Loading recent orders"/>

Use the ``variant`` prop to change the style of the animation:

* ``ring`` (default): an open ring that rotates;
* ``braille``: a rectangle of 2x4 dots, like a braille character, with a
  light that runs around it;
* ``spokes``: short lines placed in a circle that light up in turn;
* ``dots``: three dots that jump one after another;
* ``bars``: three vertical bars that grow one after another.

.. code-block:: twig

    <twig:ea:Spinner variant="braille"/>

    <twig:ea:Spinner variant="dots"/>

Use the ``size`` prop (``sm``, ``md`` or ``lg``) to change its size. The
default size is the same as the size of icons displayed next to text:

.. code-block:: twig

    <twig:ea:Spinner size="sm"/>

    <twig:ea:Spinner size="lg"/>

Set the ``--spinner-size`` CSS property of the spinner to use any other size.
For example, use ``1em`` to make it as big as the text around it:

.. code-block:: twig

    <twig:ea:Spinner style="--spinner-size: 1em"/>

The spinner doesn't define its own color. It uses the text color of its
container, so it matches the button, alert or text where you display it. Use
any CSS class that sets the text color to change it:

.. code-block:: twig

    <twig:ea:Spinner class="text-success"/>

When a visible text already says what is loading (e.g. inside a button or
next to a message), pass an empty ``label``. This hides the spinner from
screen readers, so they don't announce the same thing twice:

.. code-block:: twig

    <twig:ea:Button disabled>
        <twig:ea:Spinner size="sm" label=""/> Saving changes
    </twig:ea:Button>

    <div role="status">
        <twig:ea:Spinner label=""/> Loading recent orders...
    </div>

Screen readers usually announce only the changes made inside an element with
``role="status"`` that is already in the page. If you add the spinner with
JavaScript, its text might not be announced. To make this more reliable,
render an empty element first and add the spinner (with an empty ``label``)
and the visible text to it when the loading starts:

.. code-block:: html

    <!-- render this empty element when the page loads -->
    <div id="orders-status" role="status"></div>

.. note::

    When the user configures their system to reduce motion, the spinner
    doesn't stop, but it moves more slowly.

Stack
-----

.. image:: images/components/stack.png
   :alt: Three buttons displayed in a row with the same space between them

Displays its contents in a column, with the same space between them. Use it
in your custom pages to lay out contents without writing any CSS:

.. code-block:: twig

    <twig:ea:Stack>
        <h2>Shipping address</h2>
        <p>{{ order.shippingAddress }}</p>
        <twig:ea:Button href="{{ edit_address_url }}">Change address</twig:ea:Button>
    </twig:ea:Stack>

The stack removes the margins of its direct children (e.g. the bottom
margin of ``<p>`` elements or the margin between alerts), so the gap is the
only space between them. Use the ``orientation`` prop to display the
contents in a row instead (e.g. the buttons of a toolbar) and ``gap`` to
change the space between them. The gap uses the spacing scale of the
theme: ``none``, ``xs``, ``sm``, ``md`` (the default), ``lg`` and ``xl``:

.. code-block:: twig

    <twig:ea:Stack orientation="horizontal" gap="sm">
        <twig:ea:Button href="{{ edit_url }}">Edit</twig:ea:Button>
        <twig:ea:Button href="{{ export_url }}">Export</twig:ea:Button>
    </twig:ea:Stack>

The ``orientation`` and ``gap`` props also accept a case of the
``Orientation`` and ``Spacing`` enums (defined in the
``EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option`` namespace),
which is useful when you compute their values in PHP.

Use ``align`` (``start``, ``center``, ``end``, ``stretch`` or ``baseline``)
to position the contents in the other axis, ``justify`` (``start``,
``center``, ``end`` or ``between``) to distribute them along the stack, and
``wrap`` to move them to a new line when they don't fit in one line. By
default, the contents of a vertical stack are as wide as the stack (e.g.
the button of the first example); use ``align="start"`` to keep their
own width. The contents of a horizontal stack keep their own height and are
centered; use ``align="stretch"`` to give them the same height (e.g. to
display several cards in a row):

.. code-block:: twig

    <twig:ea:Stack orientation="horizontal" justify="between">
        <h2>Pending orders</h2>
        <twig:ea:Button href="{{ export_url }}">Export</twig:ea:Button>
    </twig:ea:Stack>

    <twig:ea:Stack orientation="horizontal" gap="xs" wrap>
        {% for tag in product.tags %}
            <twig:ea:Badge>{{ tag.name }}</twig:ea:Badge>
        {% endfor %}
    </twig:ea:Stack>

.. tip::

    The CSS of your application always wins over the CSS of the stack,
    including the margins of its children. For example, add a class with
    ``flex-direction: row`` to change the direction only on large screens.

Steps
-----

.. image:: images/components/steps.png
   :alt: The four steps of a checkout process

Renders the steps of a process with several steps, such as a wizard, the
onboarding of new users or the status of an order. Each step is a
``Steps:Item`` component and you decide the status of each step in your
template (``complete``, ``current`` or ``upcoming``, which is the default):

.. code-block:: twig

    <twig:ea:Steps>
        <twig:ea:Steps:Item label="Cart" status="complete"/>
        <twig:ea:Steps:Item label="Shipping" status="current"/>
        <twig:ea:Steps:Item label="Payment"/>
        <twig:ea:Steps:Item label="Review"/>
    </twig:ea:Steps>

The number of each step is added automatically. Completed steps display a
check instead of the number, and the ``icon`` prop displays any icon instead
of the number and the check. Use the ``description`` prop to display a short
text below the label. If the description needs HTML contents (e.g. a link),
pass it as the contents of the item:

.. code-block:: twig

    <twig:ea:Steps:Item label="Account" icon="fa-user"
        description="Your name and email"/>

    <twig:ea:Steps:Item label="Shipped" status="complete">
        Tracking number: <a href="{{ tracking_url }}">{{ tracking_number }}</a>
    </twig:ea:Steps:Item>

The ``href`` prop renders the step as a link. This is useful to let people go
back to the steps they already completed:

.. code-block:: twig

    <twig:ea:Steps:Item label="Product details" status="complete"
        href="{{ product_details_url }}"/>

The whole step is the link, so don't add links to the contents of a step
that defines ``href`` (browsers don't allow a link inside another link).

By default, steps are displayed in a row. Use ``orientation="vertical"`` to
display them in a column, which works better with long descriptions. On narrow
screens, steps are always displayed in a column. Use the ``size`` prop
(``sm`` or ``lg``) to render smaller or larger steps:

.. code-block:: twig

    <twig:ea:Steps orientation="vertical" size="sm">
        {# ... #}
    </twig:ea:Steps>

The ``orientation`` and ``size`` props also accept a case of the
``Orientation`` and ``Size`` enums (defined in the
``EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option`` namespace),
which is useful when you compute their values in PHP.

.. tip::

    The component renders an ordered list and tells screen readers which step
    is the current one and whether each step is completed, so you don't need
    to add that information to the labels.

Switch
------

.. image:: images/components/switch.png
   :alt: Two switches with labels, the first one turned on

Renders an accessible toggle switch, used to represent boolean values
(internally it's an ``<input type="checkbox">`` field, so you can use it in
your own forms). It's also what :doc:`BooleanField </fields/BooleanField>`
renders when displaying boolean values as switches:

.. code-block:: twig

    <twig:ea:Switch/>

    <twig:ea:Switch checked/>

    {# when submitting the form, this sends settings[newsletter]=yes #}
    <twig:ea:Switch name="settings[newsletter]" value="yes" checked/>

Use the ``label`` prop to display a text next to the switch. The component
wraps the switch and the text in a ``<label>`` element, so clicking the text
also toggles the switch and you don't need to define an ``id``. When the
text needs HTML contents (e.g. a link), use the ``label`` block instead:

.. code-block:: twig

    <twig:ea:Switch name="newsletter" label="Send me the monthly newsletter"/>

    <twig:ea:Switch name="terms" required>
        <twig:block name="label">
            I accept the <a href="{{ path('terms') }}">terms of service</a>
        </twig:block>
    </twig:ea:Switch>

The ``label`` and ``ariaLabel`` props accept strings (which are escaped) and
translatable objects (which are translated), like the ones created with the
``t()`` function. Other attributes that you pass to the component
(``class``, ``data-*``, etc.) are added to the ``<input>`` element, not to
the ``<label>``.

If the label must be in a different place of the page, use the ``id`` prop to
link the switch to your own ``<label for="...">`` element. Use the
``required`` prop to make the switch mandatory in your form.

By default, the checked state uses the primary color of the backend. Use the
``color`` prop (``primary``, ``success``, ``warning``, ``danger`` or ``info``,
as a string or a ``Color`` enum case) to change it, and ``size="sm"`` to
render a smaller switch:

.. code-block:: twig

    <twig:ea:Switch color="success" label="Published" checked/>

    <twig:ea:Switch size="sm" ariaLabel="Featured" disabled/>

.. tip::

    When the switch doesn't have a visible label, pass the ``ariaLabel`` prop
    to keep it accessible to screen readers.

.. versionadded:: 5.12

    The ``label`` and ``color`` props were introduced in EasyAdmin 5.12.
    In previous versions, the color was defined with the ``variant`` prop.

Tabs
----

.. image:: images/components/tabs.png
   :alt: Three tabs with icons, one of them with a badge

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

.. image:: images/components/textarea.png
   :alt: A textarea with some contents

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

Timeline
--------

.. image:: images/components/timeline.png
   :alt: The history of changes of a product

Renders a vertical list of events in chronological order, such as the
history of an order, an audit trail or an activity feed. Each event is a
``Timeline:Item`` component, and a line connects the markers of all the
events:

.. code-block:: twig

    <twig:ea:Timeline>
        <twig:ea:Timeline:Item title="Order placed" time="Dec 9, 10:24">
            The customer paid with a credit card.
        </twig:ea:Timeline:Item>
        <twig:ea:Timeline:Item title="Order shipped" time="Dec 10, 16:05"/>
    </twig:ea:Timeline>

The ``time`` prop is the text displayed to users, so format the date before
passing it (e.g. with the ``date`` filter). The
``datetime`` prop is optional and stores the same date in a format that
machines understand (e.g. ``2026-12-09T10:24``). You can also pass a
``DateTimeInterface`` object to it. When you pass it, the time is rendered as
a ``<time>`` HTML element. The contents of the item are its description.

By default, the marker of each item is a small gray dot. Use the ``icon`` prop
to display an icon instead and the ``color`` prop (``primary``, ``success``,
``warning``, ``danger`` or ``info``) to change the color of the marker:

.. code-block:: twig

    <twig:ea:Timeline>
        {% for change in order.statusChanges %}
            <twig:ea:Timeline:Item
                title="{{ change.label }}"
                time="{{ change.createdAt|date('M j, H:i') }}"
                datetime="{{ change.createdAt|date('c') }}"
                icon="{{ change.isError ? 'fa-solid fa-xmark' : 'fa-solid fa-check' }}"
                color="{{ change.isError ? 'danger' : 'success' }}"
            />
        {% endfor %}
    </twig:ea:Timeline>

The ``title`` prop is escaped. Use the ``title`` block when the title
includes HTML contents, like links. Use the ``marker`` block to replace the
default marker with your own contents, like the avatar of the person who did
the action:

.. code-block:: twig

    <twig:ea:Timeline:Item time="2 hours ago">
        <twig:block name="title">
            <a href="{{ user_url }}">{{ user.name }}</a> approved the refund
        </twig:block>
        <twig:block name="marker">
            <img src="{{ user.avatarUrl }}" alt="">
        </twig:block>
    </twig:ea:Timeline:Item>

Images in the marker are resized to fit it. Screen readers read the custom
marker, so use an empty ``alt`` when the title already includes the same
information (as in this example) to not repeat it.

Use the ``size`` prop of the ``Timeline`` component (``sm``, ``md`` or
``lg``) to change the size of the markers, the text and the space between
items:

.. code-block:: twig

    <twig:ea:Timeline size="sm">...</twig:ea:Timeline>

.. tip::

    Screen readers ignore the default markers (dots and icons), so don't use
    the color or the icon as the only way to show the meaning of an event:
    include it in the title too (e.g. "Payment failed" instead of "Payment"
    with a red marker).

ToggleGroup
-----------

.. image:: images/components/toggle-group.png
   :alt: A group of four options, one of them selected

Renders a set of options where one or several of them are selected, like
the buttons that change the period of a chart or the filters of a list.
Each option is a ``ToggleGroup:Item`` component, and the ``selected`` prop
marks the selected options:

.. code-block:: twig

    <twig:ea:ToggleGroup aria-label="Sales period">
        <twig:ea:ToggleGroup:Item value="day">Day</twig:ea:ToggleGroup:Item>
        <twig:ea:ToggleGroup:Item value="week" selected>Week</twig:ea:ToggleGroup:Item>
        <twig:ea:ToggleGroup:Item value="month">Month</twig:ea:ToggleGroup:Item>
    </twig:ea:ToggleGroup>

The ``aria-label`` attribute gives the group an accessible name. Add it when
there is no visible text that describes the options.

Each item renders a different HTML element depending on its props:

* **Buttons** (the default): clicking an item presses it and releases the
  other items of the group. Clicking the pressed item releases it, so the
  group can end up with no pressed items (use form inputs when one option
  must always be selected). Add the ``multiple`` prop to the group to allow
  pressing several items at the same time. When an item changes, it
  dispatches an ``ea.toggle-group.change`` event, which bubbles up and
  includes the ``item``, the ``group``, the ``pressed`` state and the
  ``value`` of the item, and the ``values`` of all the pressed items of the
  group;
* **Links**: items with an ``href`` prop are rendered as links. The
  selected link gets the ``aria-current="true"`` attribute (pass
  ``aria-current="page"`` when the link points to the current page);
* **Form inputs**: items with a ``name`` prop are rendered as native radio
  buttons (one selected option) or checkboxes (several selected options,
  with ``type="checkbox"``). They are submitted with their form and they
  don't need JavaScript.

.. code-block:: twig

    <twig:ea:ToggleGroup aria-label="Order status">
        <twig:ea:ToggleGroup:Item href="{{ path('admin_order_index') }}" selected>
            All
        </twig:ea:ToggleGroup:Item>
        {# ... #}
    </twig:ea:ToggleGroup>

    {# submitting the form sends the value of the selected item #}
    <twig:ea:ToggleGroup aria-label="Shipping method">
        <twig:ea:ToggleGroup:Item name="shipping" value="standard" selected>
            Standard
        </twig:ea:ToggleGroup:Item>
        <twig:ea:ToggleGroup:Item name="shipping" value="express">
            Express
        </twig:ea:ToggleGroup:Item>
    </twig:ea:ToggleGroup>

In items rendered as form inputs, the attributes prefixed with ``input:``
(e.g. ``input:required``) and the ``aria-label`` attribute are added to the
``<input>`` element; the other attributes are added to its ``<label>``.

Use the ``icon`` prop of the items to display an icon before their label.
Items without a label need an ``aria-label`` attribute to be accessible.
The ``disabled`` prop disables an item:

.. code-block:: twig

    <twig:ea:ToggleGroup aria-label="Color scheme">
        <twig:ea:ToggleGroup:Item icon="fa-solid fa-sun" aria-label="Light" selected/>
        <twig:ea:ToggleGroup:Item icon="fa-solid fa-moon" aria-label="Dark"/>
        <twig:ea:ToggleGroup:Item icon="fa-solid fa-desktop" aria-label="System" disabled/>
    </twig:ea:ToggleGroup>

By default, the items are joined in a single control. Use the ``gap`` prop
(``xs``, ``sm``, ``md``, ``lg`` or ``xl``) to display each item as a
separate button with that space between them. Use the ``radius`` prop to
change their border radius (``none``, ``sm``, ``md``, ``lg`` or ``full``;
``full`` makes them pill-shaped) and the ``size`` prop to make them smaller
(``sm``) or larger (``lg``):

.. code-block:: twig

    <twig:ea:ToggleGroup aria-label="Tags" gap="sm" radius="full" size="sm" multiple>
        <twig:ea:ToggleGroup:Item selected>Returning</twig:ea:ToggleGroup:Item>
        <twig:ea:ToggleGroup:Item>Wholesale</twig:ea:ToggleGroup:Item>
    </twig:ea:ToggleGroup>

.. _`Twig Components`: https://symfony.com/bundles/ux-twig-component/current/index.html
.. _`shadcn/ui Sidebar`: https://ui.shadcn.com/docs/components/base/sidebar
.. _`FontAwesome icons`: https://fontawesome.com/v6/search?m=free
.. _`ISO 3166-1 alpha-2`: https://en.wikipedia.org/wiki/ISO_3166-1_alpha-2
.. _`CSRF attacks`: https://symfony.com/doc/current/security/csrf.html
.. _`Content Security Policy`: https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP
