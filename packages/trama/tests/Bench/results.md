# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.405 ms | 2.0 ms | 40,756 B | 50,000 B |
| Table, 100 rows and 5 columns | 0.757 ms | 4.0 ms | 75,259 B | 95,000 B |
| One text field | 0.034 ms | 0.2 ms | 809 B | 1,000 B |
| Form of 40 text fields | 1.097 ms | 5.0 ms | 32,484 B | 40,000 B |
| Form of 10 selects | 0.413 ms | 2.0 ms | 15,625 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.044 ms | 5.0 ms | 20,173 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 1.775 ms | 9.0 ms | 35,645 B | 43,000 B |
| Update of that table block, one request | 1.119 ms | 6.0 ms | 16,296 B | 20,000 B |
