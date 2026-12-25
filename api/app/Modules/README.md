# Modules

One folder per business area. A module holds its own models, actions, requests, resources, controllers and routes. Current modules: Access, History, Lists, Files, Operations, Backups, Vehicles, Drivers, Jobs, Trips, Fuel, Expenses, Repairs, Services, Parts, Incidents, Reminders, Months, Reports.

- Controllers validate, authorise, call one Action and return a Resource.
- Actions make the change, inside a database transaction.
- A module may call another module's Actions and read its models. It never writes to another module's tables directly.
