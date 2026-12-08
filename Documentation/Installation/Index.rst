..  _installation:

============
Installation
============

Install the extension with Composer:

..  code-block:: bash

    composer require erhaweb/l10ntable-extended

In installations without Composer, install `l10ntable_extended` in the Extension
Manager.

Flush all caches afterwards. No further configuration is required. Translations
of the labels are provided by the language packs of TYPO3.

..  _installation-requirements:

Requirements
============

*   TYPO3 13.4 LTS or 14.3 LTS with the system extension `info`. TYPO3 13.4.18
    is the first 13.4 release with the access check for backend AJAX routes
    that the extension relies on (`TYPO3-CORE-SA-2025-021
    <https://typo3.org/security/advisory/typo3-core-sa-2025-021>`__).
*   PHP 8.2 or higher. The PHP version must also meet the requirements of the
    installed TYPO3 version.

..  _installation-permissions:

Permissions
===========

Editors can select fields if their backend user groups grant

*   access to the :guilabel:`Localization Overview` module and
*   :guilabel:`Read & Write` for pages in the :guilabel:`Table permissions`.

The :guilabel:`Allowed fields` of the groups determine which fields can be
selected, see :ref:`usage-offered-fields`.
