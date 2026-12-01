# 🐠 PinoyDex
### Exploring the Diversity of Selected Philippine Reef Fish Species Through a Digital Database

PinoyDex is a web-based Philippine reef fish biodiversity database designed to help students, researchers, and general users explore selected reef fish species recorded in Philippine waters.

The system provides organized species information, including scientific names, common names, descriptions, local names, geographic distribution, conservation status, endemicity, safety-related information, and image credits.

---

## 📌 Project Overview

PinoyDex aims to make Philippine reef fish information easier to access through a searchable digital database. It uses a relational database structure to organize species information and provide a user-friendly browsing experience.

The project also includes an administrator interface for managing fish species records and maintaining database information.

## ✨ Features

### Public Features
- Browse selected Philippine reef fish species.
- View detailed species information.
- Search species by common, scientific, or local name.
- Filter species by geographic region.
- View species family and conservation status.
- Identify Philippine endemic species.
- View venomous or toxic indicators.
- Access image credits and information sources.

### Administrator Features
- Secure administrator login.
- Dashboard with database statistics.
- Add new fish species.
- Edit existing species records.
- Delete species records.
- Manage fish families.
- Manage geographic regions.
- Manage conservation statuses.

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Server-side development |
| MySQL / MariaDB | Database management |
| HTML5 | Webpage structure |
| CSS3 | Website styling |
| JavaScript | Interactive functionality |
| XAMPP | Local development environment |

## 🗄️ Database Structure

The PinoyDex database uses the following tables:

| Table | Description |
|---|---|
| `species` | Stores fish species information. |
| `family` | Stores fish family classifications. |
| `conservation_status` | Stores conservation categories. |
| `local_name` | Stores local names and their languages. |
| `region` | Stores geographic regions. |
| `species_region` | Connects species to their geographic regions. |
| `admin_users` | Stores administrator account information. |

## 🚀 Installation and Setup

Follow these steps to run PinoyDex locally.

### 1. Install XAMPP

Download and install XAMPP:

https://www.apachefriends.org/

### 2. Clone the Repository

Open your terminal and execute:

```bash
git clone https://github.com/YOUR-USERNAME/YOUR-REPOSITORY.git
```

Replace the repository URL with your actual GitHub repository URL.

### 3. Move the Project

Place the downloaded project folder inside:

```text
C:\xampp\htdocs\
```

For example:

```text
C:\xampp\htdocs\pinoydex
```

### 4. Start XAMPP

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### 5. Create the Database

1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Create a database named:

```text
pinoydex
```

3. Import the project's SQL database export.

### 6. Configure the Database Connection

Check your database configuration file and update the connection settings if necessary.

Example:

```php
$host = 'localhost';
$dbname = 'pinoydex';
$username = 'root';
$password = '';
```

Use the actual configuration required by your project.

### 7. Open the Website

Visit:

```text
http://localhost/pinoydex/
```

The administrator login page and public website can be accessed through the routes configured in the project.

---

## 📚 Data Sources and Attribution

Species information is collected from secondary references, including:

- [FishBase](https://www.fishbase.org/)
- [IUCN Red List](https://www.iucnredlist.org/)
- [Wikimedia Commons](https://commons.wikimedia.org/)

Images should retain their individual photographer credits, source links, and applicable licenses.

Scientific names, endemicity classifications, conservation categories, and safety information should be verified against reliable species-specific references.

## 🎯 Project Objectives

1. Develop a searchable digital database of selected Philippine reef fish species.
2. Organize species information using a relational database.
3. Provide accessible species search and filtering functions.
4. Present information about species distribution, conservation, and endemicity.
5. Develop an administrator interface for managing species records.

## ⚠️ Disclaimer

PinoyDex is an educational and informational project. It is not a substitute for professional taxonomic identification, official conservation assessments, or scientific field research.

Users should consult the original references for authoritative species information.

## 👨‍💻 Development

Developed as an academic project for the Philippine Biodiversity Database / IT PIT requirement.

**Project:** PinoyDex  
**Institution:** University of Science and Technology of Southern Philippines (USTP)  
**Campus:** Villanueva Campus  
**Academic Year:** 2026–2027

## 📄 License

The project team proposes the Creative Commons Attribution 4.0 International (CC BY 4.0) license for original descriptive content and database structure, subject to approval.

Third-party images retain their respective licenses and attribution requirements.
