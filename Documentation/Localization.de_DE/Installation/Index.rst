..  _installation:

============
Installation
============

Die Extension wird mit Composer installiert:

..  code-block:: bash

    composer require erhaweb/l10ntable-extended

In Installationen ohne Composer wird `l10ntable_extended` über den
Extension Manager installiert.

Anschließend müssen alle Caches geleert werden. Eine weitere Konfiguration ist
nicht erforderlich. Die deutschen Bezeichnungen stellen die Sprachpakete von
TYPO3 bereit.

..  _installation-requirements:

Voraussetzungen
===============

*   TYPO3 13.4 LTS oder 14.3 LTS mit der System-Extension `info`. Die
    Zugriffsprüfung für AJAX-Routen des Backends, auf der die Extension aufbaut,
    ist in TYPO3 v13 erst ab Version 13.4.18 enthalten
    (`TYPO3-CORE-SA-2025-021
    <https://typo3.org/security/advisory/typo3-core-sa-2025-021>`__).
*   PHP 8.2 oder höher. Die PHP-Version muss außerdem den Anforderungen der
    installierten TYPO3-Version entsprechen.

..  _installation-permissions:

Berechtigungen
==============

Redakteure können Felder auswählen, wenn ihre Backend-Benutzergruppen Folgendes
erlauben:

*   Zugriff auf das Modul :guilabel:`Übersicht über die Lokalisierung`
*   :guilabel:`Lesen & Schreiben` für Seiten in den
    :guilabel:`Tabellenberechtigungen`

Welche Felder zur Auswahl stehen, wird in den Gruppen unter
:guilabel:`Zulässige Felder` festgelegt, siehe :ref:`usage-offered-fields`.
