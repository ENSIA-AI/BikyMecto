# BikyMecto
  From A to b, no more Stressia!
## What is BikyMecto
BikyMecto is a transportation Service made for students, in which we rent them bikes to complete their daily activities, or as we say: no more Stressia!
BikyMecto lets our students enjoy a stress-free journey away from school obligations and pressure.

## The 5 CRUD Services we're deploying:

- Bike Rentals (Main Service)
- Co-Op services (Shared rides etc...)
- Enabling Accounts (Creating, deleting, etc..)
- Leaving Comments and reviews
- Calculating the overall trajectory time (using google maps)
- Optional: Delivery of some light items (water, snacks, medecine, etc..) -Not Deployed-

## Project Structure
The repository is organized as follows:
```
Final Project/
│
├── BikyMecto/               # Main website folder
│
├── bikemectodb.sql          # Database file
│
├── Report/                  # Project documentation
│   ├── First_Half_Report.pdf
│   └── Second_Half_Report.pdf
│
├── Video/                   # Project presentation link file (size regulations conflicts)
│   └── Website_Presentation_link.txt
│
└── README.md                # Project description and instructions
```

## How to Run the Project

Either using the hosted website url: https://bikymecto.lovestoblog.com/html/Landing.html (PS: it is advisable to read the PS in Second_Half_Report.pdf regarding the hosting) Or locally following these steps:

1. Import the database:
   - Open phpMyAdmin.
   - Create a new database (e.g., `bikemectodb`).
   - Import the `bikemectodb.sql` file.

2. Place the `BikyMecto` folder inside your `htdocs` directory (if using XAMPP).
3. Start **Apache** and **MySQL** from XAMPP.
4. Open your browser and navigate to:
http://localhost/BikyMecto

## Documentation & Presentation

- The **Report/** folder contains the full semester reports in PDF format.
- The **Video/** folder contains the recorded presentation of the platform and its features.

