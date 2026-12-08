..  _known-problems:

==============
Known problems
==============

..  _known-problems-large-forms:

Large editing forms
===================

The editing form grows with the number of listed pages and selected fields. It
can become slow or exceed limits of the server, for example the maximum length
of a URL or the PHP setting `max_input_vars`. In this case, reduce the
:guilabel:`Depth` or select fewer fields.
