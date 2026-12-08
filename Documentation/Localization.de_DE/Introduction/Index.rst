..  _introduction:

==========
Einführung
==========

Die :guilabel:`Übersicht über die Lokalisierung` (in TYPO3 v13
:guilabel:`Übersetzungsübersicht`) kann alle aufgelisteten Seiten einer Sprache
in einem gemeinsamen Formular öffnen. Die Felder dieses Formulars gibt TYPO3
fest vor: Titel, Navigationstitel und Sichtbarkeit, bei der Standardsprache
zusätzlich die Lokalisierungseinstellungen.

Mit dieser Extension wählen alle Backend-Benutzer selbst, welche Seitenfelder
sie bearbeiten möchten. So lassen sich beispielsweise Untertitel, URL-Segmente
und Beschreibungen für Suchmaschinen eines ganzen Seitenbaums in einem Formular
übersetzen.

..  figure:: /Images/FieldSelectorLocalizationOverview.png
    :alt: Dialog „Zu bearbeitende Felder auswählen“ mit den ausgewählten Feldern Seitentitel, URL Segment, Alternativer Navigationstitel, Untertitel und Beschreibung für Suchmaschinen

    Auswahl der zu bearbeitenden Seitenfelder

..  _introduction-features:

Funktionen
==========

*   Die Felder werden direkt in der
    :guilabel:`Übersicht über die Lokalisierung` ausgewählt. Auch Seitenfelder
    anderer Extensions stehen zur Verfügung.
*   Die Auswahl gilt für die Standardsprache und alle Übersetzungen.
*   Sie wird pro Backend-Benutzer gespeichert. Die Standardfelder von TYPO3
    lassen sich jederzeit wiederherstellen.
*   Eine Konfiguration ist nicht erforderlich. Berechtigungen, Dialog und
    Bearbeitungsformular stammen von TYPO3.
*   Alle anderen Backend-Module bleiben unverändert.

..  _introduction-compatibility:

Kompatibilität
==============

..  csv-table::
    :header: "Extension", "TYPO3", "PHP"

    "2.x", "13.4 LTS (ab 13.4.18), 14.3 LTS", ">= 8.2"
    "1.x", "12.4 LTS, 13.4 LTS", "8.1 - 8.3"
