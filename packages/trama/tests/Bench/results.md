# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.393 ms | 2.0 ms | 40,756 B | 50,000 B |
| Table, 100 rows and 5 columns | 0.727 ms | 4.0 ms | 75,259 B | 95,000 B |
| One text field | 0.032 ms | 0.2 ms | 809 B | 1,000 B |
| Form of 40 text fields | 1.065 ms | 5.0 ms | 32,484 B | 40,000 B |
| Form of 10 selects | 0.409 ms | 2.0 ms | 15,625 B | 20,000 B |
