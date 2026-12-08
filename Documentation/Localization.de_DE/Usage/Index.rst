..  _usage:

==========
Verwendung
==========

Zuerst wird die :guilabel:`Übersicht über die Lokalisierung` geöffnet und eine
Seite im Seitenbaum ausgewählt. In TYPO3 v14 befindet sich das Modul unter
:guilabel:`Inhalt > Status`. In TYPO3 v13 heißt es
:guilabel:`Übersetzungsübersicht` und befindet sich unter
:guilabel:`Web > Info`.

..  figure:: /Images/LocalizationOverview.png
    :alt: Übersicht über die Lokalisierung für einen Seitenbaum in Englisch, Deutsch, Französisch und Italienisch mit sichtbaren, verborgenen und fehlenden Übersetzungen und der Schaltfläche „Felder auswählen“ im Modulkopf

    :guilabel:`Übersicht über die Lokalisierung` mit der Schaltfläche
    :guilabel:`Felder auswählen`

..  _usage-field-selector:

Felder auswählen
================

:guilabel:`Felder auswählen` im Modulkopf öffnet den Dialog
:guilabel:`Zu bearbeitende Felder auswählen`.

..  figure:: /Images/FieldSelectorLocalizationOverview.png
    :alt: Dialog „Zu bearbeitende Felder auswählen“ mit Suchfeld, Sammelaktionen, fünf ausgewählten Feldern und den Schaltflächen „Abbruch“, „Auf Standard zurücksetzen“ und „Aktualisieren“

    Fünf Felder sind zur Bearbeitung ausgewählt

*   Das Suchfeld durchsucht Feldbezeichnungen und technische Feldnamen.
*   :guilabel:`Alle auswählen`, :guilabel:`Keine auswählen` und
    :guilabel:`Auswahl umkehren` ändern nur die Felder, die dem Suchbegriff
    entsprechen.
*   :guilabel:`Aktualisieren` speichert die Auswahl und lädt das Modul neu.
    Solange kein Feld ausgewählt ist, ist die Schaltfläche deaktiviert.
*   :guilabel:`Auf Standard zurücksetzen` wählt die Standardfelder von TYPO3
    aus. :guilabel:`Aktualisieren` entfernt danach die individuelle Auswahl.
    Wird vorher noch ein Feld geändert, gilt die Auswahl wieder als individuell.
*   :guilabel:`Abbruch` verwirft alle Änderungen.

..  _usage-editing:

Seiten einer Sprache bearbeiten
===============================

Die Bearbeiten-Schaltfläche im Kopf einer Sprachspalte öffnet alle aufgelisteten
Seiten dieser Sprache mit den ausgewählten Feldern. Sie heißt bei der
Standardsprache :guilabel:`Alle Seiteneigenschaften bearbeiten` und bei
Übersetzungen :guilabel:`Alle übersetzten Seiteneigenschaften bearbeiten`
(in TYPO3 v13 :guilabel:`Alle Übersetzungen bearbeiten`).

..  figure:: /Images/LocalizationOverviewEditTranslations.png
    :alt: Bearbeitungsformular mit den deutschen Übersetzungen der Seiten „Products“ und „Servo motors“, beschränkt auf die ausgewählten Felder

    Die deutschen Übersetzungen der Produktseiten mit den ausgewählten Feldern

Ohne individuelle Auswahl öffnen die Schaltflächen die Standardfelder von TYPO3:
:sql:`title`, :sql:`nav_title` und :sql:`hidden`, bei der Standardsprache
zusätzlich :sql:`l18n_cfg`.

..  _usage-record-context:

Felder im Bearbeitungsformular
==============================

Welche der ausgewählten Felder bei einer Seite erscheinen, entscheidet das
Bearbeitungsformular von TYPO3. Ein Feld kann aus folgenden Gründen fehlen:

*   Der Seitentyp enthält das Feld nicht.
*   Eine Anzeigebedingung ist nicht erfüllt. :sql:`TSconfig` und :sql:`editlock`
    werden beispielsweise nur Administratoren angezeigt.
*   `TCEFORM`-Einstellungen im Page TSconfig blenden das Feld aus.

Ist keines der ausgewählten Felder verfügbar, wird die Seite ohne Felder
aufgeführt.

Bei Übersetzungen ist außerdem die TCA-Konfiguration des Feldes maßgeblich:

:ref:`l10n_mode <t3tca:columns-properties-l10n-mode>` = `exclude`
    Das Feld, zum Beispiel :sql:`l18n_cfg`, wird nicht angezeigt. In Kombination
    mit :ref:`l10n_display <t3tca:columns-properties-l10n-display>` =
    `defaultAsReadonly` ist der Wert der Standardsprache sichtbar, aber nicht
    bearbeitbar.

:ref:`allowLanguageSynchronization <t3tca:tca-property-behaviour-allowlanguagesynchronization>`
    Jede Übersetzung hat entweder einen eigenen Wert oder übernimmt den Wert der
    Standardsprache oder ihrer Quellsprache. Die Quellsprache ist die Sprache,
    aus der die Seite übersetzt wurde.

    Bei Relationen wie :sql:`media` gilt diese Einstellung für die Relation
    selbst. Übersetzbare Eigenschaften der verknüpften Datensätze, zum Beispiel
    der Alternativtext einer Dateireferenz, bleiben in der Übersetzung
    bearbeitbar.

Die Feldauswahl beschränkt lediglich die im Bearbeitungsformular dargestellten
Felder. Die reguläre Verarbeitung durch den DataHandler von TYPO3 einschließlich
der Sprachsynchronisierung bleibt unverändert. Nicht ausgewählte Felder und
Relationen werden nicht unmittelbar bearbeitet, ihre Werte können sich durch
diese Verarbeitung jedoch ändern.

..  _usage-offered-fields:

Verfügbare Felder
=================

Der Dialog enthält alle im TCA konfigurierten Felder der Tabelle :sql:`pages`,
auch die Felder anderer Extensions. Ausgenommen sind

*   technische Felder, die TYPO3 selbst pflegt, zum Beispiel die Sprache und das
    Änderungsdatum,
*   nicht bearbeitbare Felder (Typ `none` oder `passthrough`, `readOnly`),
*   bei Redakteuren Felder, die in ihren Backend-Benutzergruppen nicht unter
    :guilabel:`Zulässige Felder` freigegeben sind.

..  _usage-persistence:

Gespeicherte Auswahl
====================

Die Auswahl gehört zum Backend-Benutzer und gilt für alle Seiten, Sites und
Sprachen. Sie bleibt nach dem Abmelden erhalten und ist unabhängig von den
Spalten, die im Modul :guilabel:`Datensätze` (in TYPO3 v13 :guilabel:`Liste`)
ausgewählt sind.

Gespeicherte Felder, die zum Beispiel nach einer Änderung der Berechtigungen
nicht mehr verfügbar sind, werden ignoriert. Bleibt kein Feld übrig, gelten die
Standardfelder von TYPO3.
