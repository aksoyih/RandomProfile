# Random Profile Generator for Turkish Data

Generate realistic random Turkish user profiles with detailed information including personal details, addresses, bank accounts, and more.

## Features

- Generates realistic Turkish names and surnames
- Valid TC Kimlik numbers
- Realistic Turkish addresses with coordinates
- Turkish phone numbers with common mobile devices
- Bank account information with Turkish banks
- Job information with Turkish company names and positions
- Marital status with spouse and children information
- Login credentials with secure password hashing
- Network information (IP, MAC addresses)
- Profile images via external services

## Requirements

- PHP 8.3 or higher
- Composer

## Installation

```bash
composer require aksoyih/random-profile
```

## Usage

```php
use Aksoyih\RandomProfile\Factory\RandomProfileFactory;

// Create factory instance
$factory = new RandomProfileFactory();

// Generate a single profile
$profile = $factory->generate();

// Generate multiple profiles
$profiles = $factory->generateMultiple(5);
```

### Large batches

Pass the fields you need to avoid generating the rest. With no field list, bulk methods use the standard summary fields. Include `loginCredentials` explicitly when you need bcrypt hashes.

```php
$fields = ['name', 'surname', 'email'];
$profiles = $factory->generateMultiple(1000, $fields, cacheProfiles: false);

foreach ($factory->generateStream(100000, $fields) as $profile) {
    // Write each profile to a file or send it to another service.
}

foreach ($factory->generateChunks(100000, 500, $fields) as $chunk) {
    // Insert up to 500 profiles at a time.
}
```

`generateMultiple()` caches profiles by default. `getCache()->get($tckn)` fills in missing fields on the first lookup and returns the complete profile. Streams and chunks skip caching by default. `generate()` with no fields still returns the complete profile immediately.

For CPU-heavy batches such as credential fixtures, CLI callers can use separate PHP worker processes:

```php
$profiles = $factory->generateParallel(100, ['tckn', 'loginCredentials'], workers: 4);
```

Parallel generation requires PHP CLI with `proc_open` enabled when using more than one worker. It returns an array and does not populate the cache. Use streams or chunks when memory matters more than CPU throughput.

## Example Output

The generated profile includes comprehensive information in the following structure:

```json
{
  "gender": "female",
  "name": "Ayşe",
  "surname": "Yılmaz",
  "tckn": "12345678901",
  "serialNumber": "ABC123XYZ",
  "birthdate": "1990-01-01",
  "age": 33,
  // ... see example.json for full structure
}
```

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## License

MIT License
