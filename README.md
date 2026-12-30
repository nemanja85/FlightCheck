# FlightCheck CLI

FlightCheck is a command-line interface (CLI) tool built with PHP 



## Installation

To install FlightCheck, follow these steps:

1. Clone the repository:
   
   ```bash
   git clone https://github.com/yourusername/flightcheck.git
   ```

2. Navigate to the project directory:


     ```bash
      cd flightcheck
      ```

3. Create the SQLite database:

   ```bash
   sqlite3 analytics.sqlite < schema.sql
   ```

Requires PHP 8.3 or newer with the `pdo_sqlite` and `simplexml` extensions.

## Usage

```bash
cli/insert <code> <city> <country>        # cli/insert JU4585 Beograd RS
cli/update <id> <code> <city> <country>   # cli/update 1 JU4585 Nis RS
cli/delete <code>                         # cli/delete JU4585
cli/export <format> <location>            # cli/export csv flights.csv
cli/import <format> <file>                # cli/import csv flights.csv
```

`format` is `json`, `csv` or `xml`.

- `export` accepts a file or a directory, and does not overwrite an existing file.
- `import` needs the fields `code`, `city` and `country`. If one record fails, for example because its code already exists, nothing is imported.

  
👤 **Nemanja Mitic**
* Github: [@Nemanja85](https://github.com/nemanja85)
* LinkedIn: [@Nemanja Mitic](https://www.linkedin.com/in/nemanjamitic1985/)



Give a ⭐️ if this project helped you!


