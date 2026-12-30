# FlightCheck CLI

FlightCheck is a small command-line tool, written in PHP, for keeping a list of flights. You can add, update and delete flights, and import or export them as JSON, CSV or XML. Everything is stored in a local SQLite database, so there is no server to set up.

## Requirements

- PHP 8.3 or newer, with the `pdo_sqlite` and `simplexml` extensions
- The `sqlite3` command-line tool, used once to create the database

## Installation

1. Clone the repository and open its folder:

   ```bash
   git clone https://github.com/nemanja85/FlightCheck.git
   cd FlightCheck
   ```

2. Create the database:

   ```bash
   sqlite3 analytics.sqlite < schema.sql
   ```

That's it, FlightCheck is ready to use.

## Usage

Each flight has a unique code, a city and a country.

| Command | What it does |
| --- | --- |
| `cli/insert <code> <city> <country>` | Adds a flight |
| `cli/update <id> <code> <city> <country>` | Replaces the details of the flight with that ID |
| `cli/delete <code>` | Deletes the flight with that code |
| `cli/export <format> <location>` | Saves all flights to a file |
| `cli/import <format> <file>` | Adds flights from a file |

For example:

```bash
cli/insert JU4585 Beograd RS
cli/update 1 JU4585 "Novi Sad" RS
cli/export csv flights.csv
cli/delete JU4585
cli/import csv flights.csv
```

Put quotes around values that contain spaces. To find a flight's ID, export your flights and look at the `id` field.

### Importing and exporting

The format can be `json`, `csv` or `xml`.

- **Export:** the location can be a file or an existing folder. In a folder, the file is named `flights.<format>`. Existing files are never overwritten.
- **Import:** the file extension must match the format, and every flight needs a `code`, `city` and `country`. If any flight can't be added, for example because its code already exists, nothing is imported.

A CSV file for import looks like this:

```csv
code,city,country
JU4585,Beograd,RS
JU380,London,GB
```

## Author

👤 **Nemanja Mitic**

- GitHub: [@nemanja85](https://github.com/nemanja85)
- LinkedIn: [Nemanja Mitic](https://www.linkedin.com/in/nemanjamitic1985/)
