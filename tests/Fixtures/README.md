# Fixtures

The JSON files are the official test suite of the Unicode MessageFormat Working Group,
copied without changes from `test/tests` of
[unicode-org/message-format-wg](https://github.com/unicode-org/message-format-wg)
at commit `16372a6a02f41728be472a5921ba7c91774edeac`.

They are © Unicode, Inc. and are used under the Unicode License (see `LICENSE` in this folder).

`MessageFormatConformanceTest` reads the `src` of every test: a test expecting a `syntax-error`
must not parse, a test expecting a data model error must fail with that error, and every other
message must parse and survive a round trip through its serialization.
