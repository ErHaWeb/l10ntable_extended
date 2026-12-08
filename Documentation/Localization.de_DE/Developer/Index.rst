..  _developer:

===========
Entwicklung
===========

..  _developer-architecture:

Architektur
===========

Die Extension speichert pro Backend-Benutzer eine Liste von Seitenfeldern und
wendet sie auf die Bearbeitungslinks der
:guilabel:`Übersicht über die Lokalisierung` an. Darstellung, Validierung und
Speicherung der Datensätze übernehmen FormEngine und DataHandler.

:file:`Classes/EventListener/LocalizationOverviewIntegration.php`
    Ergänzt die Schaltfläche :guilabel:`Felder auswählen` im Modulkopf über das
    PSR-14-Event :php:`ModifyInfoModuleContentEvent`.

:file:`Build/Sources/TypeScript/field-selector.ts`
    Öffnet den Dialog und steuert Suche, Sammelaktionen, Zurücksetzen und
    Speichern. Die JavaScript-Komponente der Core-Spaltenauswahl
    (:js:`ColumnSelectorButton`) lässt sich hierfür nicht unmittelbar
    wiederverwenden, da sie die Auswahl fest im Kontext des Moduls
    :guilabel:`Datensätze` speichert und kein Zurücksetzen auf die
    Standardfelder unterstützt. Das betrifft nur die JavaScript-Komponente, das
    Core-Template des Dialogs wird wiederverwendet. Siehe auch
    :ref:`developer-javascript`.

:file:`Classes/Controller/FieldSelectorController.php`
    Rendert das Core-Template `ColumnSelector` (`GET`) und speichert die Auswahl
    (`POST`). TYPO3 prüft das Routen-Token und über die Routenoption
    `inheritAccessFromModule` den Zugriff auf das Modul. Der Controller prüft
    die Berechtigung, :sql:`pages` zu bearbeiten.

:file:`Classes/Service/PageFieldSelection.php`
    Ermittelt die :ref:`verfügbaren Felder <usage-offered-fields>` über die TCA
    Schema API. Übermittelte und gespeicherte Auswahlen werden damit validiert.
    Gespeichert wird die Auswahl in den Moduldaten des Backend-Benutzers
    (:sql:`be_users.uc`) unter dem Schlüssel
    `l10ntable_extended/web_info_translations`. Ein fehlender Eintrag und eine
    leere Liste bedeuten beide, dass die Standardfelder von TYPO3 gelten.

:file:`Classes/Routing/LocalizationOverviewUriBuilder.php`
    Ersetzt die Beschränkung `columnsOnly` der Bearbeitungslinks, wenn der
    Benutzer Felder ausgewählt hat. Eine leere Beschränkung wird nie erzeugt,
    weil sie das vollständige Bearbeitungsformular öffnen würde.

..  _developer-javascript:

JavaScript-Build
================

TYPO3 v13 und v14 verwenden dieselbe TypeScript-Implementierung. Die Datei
:file:`Resources/Public/JavaScript/field-selector.js` wird daraus generiert, ist
versioniert und darf nicht direkt bearbeitet werden.

`Build/Scripts/runTests.sh -s buildJs`
    Prüft die Typen strikt gegen die Quellen beider TYPO3-Versionen und
    generiert das minifizierte JavaScript.

`Build/Scripts/runTests.sh -s checkJs`
    Führt denselben Build aus, vergleicht das Ergebnis aber nur mit der
    versionierten Datei.

Die TYPO3-Quellen stammen aus dem npm-Paket `typo3-typescript-sources`, einer
inoffiziellen Kopie der TypeScript-Dateien des TYPO3 Core. Alle
Node.js-Abhängigkeiten dienen nur der Entwicklung. Installation und Verwendung
der Extension erfordern weder Node.js noch einen Build.

..  _developer-di:

Abhängigkeiten von TYPO3-Interna
================================

:php:`\TYPO3\CMS\Info\Controller\TranslationStatusController`
    :file:`Configuration/Services.yaml` injiziert den
    :php:`LocalizationOverviewUriBuilder` ausschließlich in diesen Controller.
    Alle anderen Services verwenden weiterhin den :php:`UriBuilder` von TYPO3.

    Da der Controller nicht Teil der öffentlichen Core-API ist, können
    Änderungen an seiner Service-Konfiguration oder der Generierung der
    Bearbeitungslinks Anpassungen der Extension erforderlich machen.
    Inkompatible Änderungen an der Dependency Injection können auch die
    Erzeugung des DI-Containers beeinträchtigen.

Template `ColumnSelector` von EXT:backend
    Der Dialog rendert dieses interne Core-Template. Änderungen an dessen
    Formular können Anpassungen des Dialogs erforderlich machen.

Die Kompatibilität mit TYPO3 v13 und v14 wird durch funktionale Tests
abgesichert.
