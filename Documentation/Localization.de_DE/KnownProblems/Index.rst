..  _known-problems:

=================
Bekannte Probleme
=================

..  _known-problems-large-forms:

Umfangreiche Bearbeitungsformulare
==================================

Das Bearbeitungsformular wächst mit der Anzahl der aufgelisteten Seiten und der
ausgewählten Felder. Es kann dadurch langsam werden oder Grenzwerte des Servers
überschreiten, zum Beispiel die maximale Länge einer URL oder die
PHP-Einstellung `max_input_vars`. In diesem Fall hilft es, die
:guilabel:`Tiefe` zu verringern oder weniger Felder auszuwählen.
