..  _upgrade:

=======================
Upgrade von Version 1.x
=======================

In Version 1.x wurden die Felder im User TSconfig oder in den
:guilabel:`Benutzereinstellungen` festgelegt. In Version 2 wählen
Backend-Benutzer sie direkt in der :guilabel:`Übersicht über die Lokalisierung`
aus.

..  _upgrade-reasons:

Gründe für die Änderung
=======================

Auswahl dort, wo sie gebraucht wird
    Welche Felder bearbeitet werden sollen, hängt von der jeweiligen Aufgabe ab.
    Benutzer können die Auswahl jetzt ändern, ohne das Modul zu verlassen und
    ohne auf administrativ gepflegtes User TSconfig angewiesen zu sein.

Keine Auswirkungen auf andere Module
    Version 1.x ersetzte den :php:`UriBuilder` des gesamten Backends durch eine
    XCLASS, um die Links eines einzigen Moduls zu ändern. Version 2 ersetzt ihn
    nur noch in der :guilabel:`Übersicht über die Lokalisierung`, siehe
    :ref:`developer-di`.

Native TYPO3-Funktionen
    Der Dialog verwendet das Formular der Spaltenauswahl von TYPO3, gespeichert
    wird die Auswahl in den Moduldaten des Backend-Benutzers. Es muss keine
    Konfiguration mehr gepflegt werden, und TYPO3 v13 und v14 nutzen denselben
    Code.

..  _upgrade-breaking-changes:

Breaking Changes
================

*   TYPO3 13.4 LTS (ab 13.4.18) oder 14.3 LTS sowie PHP 8.2 oder höher sind
    erforderlich. TYPO3 12.4 und PHP 8.1 werden nicht mehr unterstützt.
*   Feldauswahlen aus Version 1.x werden nicht übernommen.
*   Administratoren können die Felder nicht mehr für Benutzer oder Gruppen
    vorgeben.
*   Folgende Einstellungen entfallen:

    *   die Feldauswahl in den :guilabel:`Benutzereinstellungen`
    *   die Extension-Konfiguration `enableUserSettings`
    *   die User-TSconfig-Optionen `tx_l10ntableextended.replaceColumnsList` und
        `tx_l10ntableextended.columnsUrlParameter` einschließlich der
        User-TSconfig-Datei der Extension

*   Die XCLASS
    :php:`\ErHaWeb\L10ntableExtended\Xclass\UriBuilder` entfällt.

..  _upgrade-steps:

Upgrade durchführen
===================

#.  Die Extension im Extension Manager oder mit Composer aktualisieren:

    ..  code-block:: bash

        composer require erhaweb/l10ntable-extended:^2.0

#.  Alle Caches leeren.

#.  Nicht mehr verwendete Einstellungen bei Bedarf aus dem Projekt entfernen:
    `tx_l10ntableextended` im User TSconfig und
    `$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['l10ntable_extended']` in
    :file:`config/system/settings.php`.

#.  Die :guilabel:`Übersicht über die Lokalisierung` öffnen und die Felder
    einmalig auswählen, siehe :ref:`usage-field-selector`. Das erledigt jeder
    Backend-Benutzer für sich.

Solange ein Benutzer keine Felder ausgewählt hat, gelten die Standardfelder von
TYPO3. Version 2 liest die von Version 1.x gespeicherten Benutzereinstellungen
nicht aus und löscht sie auch nicht.
