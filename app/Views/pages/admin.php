<?php
/**
 * Template of the admin panel.
 *
 * Sections (switched by the address: admin.php#users, #reports ...):
 *   Dashboard, Users, Adventures, Bookings, Messages — filled with AJAX by js/pages/admin/*.js
 *   Reports  — rendered right here from the variables below (server-side)
 *   Settings — the "Reset demo data" button
 *
 * Variables: $period, $periodError, $monthlyRevenue, $topAdventures, $categoryPerformance,
 *            $topCustomers, $adventuresWithoutBookings, $regionSummary, $categories, $regions.
 */

$monthName = fn (string $yearMonth): string => (new DateTimeImmutable($yearMonth . '-01'))->format('F Y');
$revenueTotal = array_sum(array_column($monthlyRevenue, 'revenue'));
$bookingsTotal = array_sum(array_column($monthlyRevenue, 'bookings'));
?>
  <main id="main">
    <div class="admin-layout">
      <aside class="admin-side">
        <h2>Admin panel</h2>
        <nav aria-label="Admin">
          <ul>
            <li><a href="#dashboard">Dashboard</a></li>
            <li><a href="#users">Users</a></li>
            <li><a href="#adventures">Adventures</a></li>
            <li><a href="#bookings">Bookings</a></li>
            <li><a href="#messages">Messages <span class="side-count" id="unread-count" hidden></span></a></li>
            <li><a href="#reports">Reports</a></li>
            <li><a href="#settings">Settings</a></li>
            <li class="side-sep" aria-hidden="true"></li>
            <li><a href="<?= url('index.php') ?>">Back to site</a></li>
            <li><button type="button" data-logout>Log out</button></li>
          </ul>
        </nav>
      </aside>

      <div class="admin-main">

        <!-- ================= Dashboard ================= -->
        <section class="admin-section" id="dashboard">
          <div class="admin-title">
            <div>
              <h1>Dashboard</h1>
              <p class="muted no-margin" id="pending-note"></p>
            </div>
            <a class="btn btn-dark btn-sm" href="#bookings">Manage bookings</a>
          </div>
          <dl class="stats">
            <div class="stat"><dt>Users</dt><dd id="stat-users">–</dd></div>
            <div class="stat"><dt>Adventures</dt><dd id="stat-adventures">–</dd></div>
            <div class="stat"><dt>Bookings</dt><dd id="stat-bookings">–</dd></div>
            <div class="stat"><dt>Revenue (confirmed)</dt><dd id="stat-revenue">–</dd></div>
          </dl>
          <div class="panel">
            <div class="panel-head"><h2>Upcoming departures — next 60 days</h2></div>
            <div class="table-wrap">
              <table class="table-nowrap">
                <thead><tr><th>Date</th><th>Trip</th><th>Bookings</th><th>People</th><th>Places left</th></tr></thead>
                <tbody id="upcoming-body"></tbody>
              </table>
            </div>
          </div>
          <div class="dash-grid">
            <div class="panel">
              <div class="panel-head"><h2>Latest bookings</h2></div>
              <div class="table-wrap">
                <table class="table-nowrap">
                  <thead><tr><th>ID</th><th>Trip</th><th>Customer</th><th>Date</th><th>Status</th></tr></thead>
                  <tbody id="recent-body"></tbody>
                </table>
              </div>
            </div>
            <div class="panel">
              <div class="panel-head"><h2>By status</h2></div>
              <ul class="status-bars" id="status-bars"></ul>
            </div>
          </div>
        </section>

        <!-- ================= Users ================= -->
        <section class="admin-section" id="users" hidden>
          <div class="admin-title">
            <h1>Users</h1>
            <div class="admin-tools">
              <label for="user-search" class="visually-hidden">Search users</label>
              <input type="search" id="user-search" placeholder="Search by name or email">
            </div>
          </div>
          <div class="table-wrap">
            <table class="table-nowrap">
              <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Registered</th><th>Bookings</th><th>Spent</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
              <tbody id="users-body"></tbody>
            </table>
          </div>
        </section>

        <!-- ================= Adventures ================= -->
        <section class="admin-section" id="adventures" hidden>
          <div class="admin-title">
            <h1>Adventures</h1>
            <button type="button" class="btn btn-primary" id="add-adventure">+ Add adventure</button>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Photo</th><th>Title</th><th>Activity</th><th>Difficulty</th><th>Duration</th><th>Price</th><th>Rating</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
              <tbody id="adventures-body"></tbody>
            </table>
          </div>
        </section>

        <!-- ================= Bookings ================= -->
        <section class="admin-section" id="bookings" hidden>
          <div class="admin-title">
            <h1>Bookings</h1>
            <div class="admin-tools">
              <label for="booking-search" class="visually-hidden">Search bookings</label>
              <input type="search" id="booking-search" placeholder="Number, trip or customer">
              <label for="status-filter" class="visually-hidden">Filter by status</label>
              <select id="status-filter">
                <option value="">All statuses</option>
<?php foreach (BookingService::STATUSES as $status): ?>
                <option><?= $status ?></option>
<?php endforeach; ?>
              </select>
            </div>
          </div>
          <p class="muted small">A status can only move forward: Pending → Confirmed → Completed, or → Cancelled. The server refuses other changes.</p>
          <div class="table-wrap">
            <table>
              <thead><tr><th>ID</th><th>Trip</th><th>Customer</th><th>Date</th><th>People</th><th>Total</th><th>Status</th></tr></thead>
              <tbody id="bookings-body"></tbody>
            </table>
          </div>
        </section>

        <!-- ================= Messages ================= -->
        <section class="admin-section" id="messages" hidden>
          <div class="admin-title"><h1>Messages</h1></div>
          <div id="messages-list"></div>
        </section>

        <!-- ================= Reports (rendered on the server) ================= -->
        <section class="admin-section" id="reports" hidden>
          <div class="admin-title">
            <div>
              <h1>Reports</h1>
              <p class="muted no-margin">Trips from <?= format_date($period->fromText()) ?> to <?= format_date($period->toText()) ?></p>
            </div>
            <form class="report-period" method="get" action="<?= url('admin.php#reports') ?>">
              <div>
                <label for="report-from">From</label>
                <input type="date" id="report-from" name="from" value="<?= e($period->fromText()) ?>">
              </div>
              <div>
                <label for="report-to">To</label>
                <input type="date" id="report-to" name="to" value="<?= e($period->toText()) ?>">
              </div>
              <button type="submit" class="btn btn-dark btn-sm">Show</button>
            </form>
          </div>
<?php if ($periodError !== null): ?>
          <div class="alert alert-error" role="alert"><?= e($periodError) ?> — showing the current year instead.</div>
<?php endif; ?>

          <div class="panel">
            <div class="panel-head">
              <h2>Revenue by month</h2>
              <span class="muted small"><?= $bookingsTotal ?> bookings · <?= format_price($revenueTotal) ?> confirmed</span>
            </div>
            <div class="table-wrap">
              <table class="table-nowrap report-table">
                <thead><tr><th>Month</th><th>Bookings</th><th>Cancelled</th><th>Travellers</th><th>Average booking</th><th>Revenue</th></tr></thead>
                <tbody>
<?php foreach ($monthlyRevenue as $row): ?>
                  <tr>
                    <td><?= e($monthName($row['month'])) ?></td>
                    <td><?= $row['bookings'] ?></td>
                    <td><?= $row['cancelled'] ?></td>
                    <td><?= $row['travellers'] ?></td>
                    <td><?= format_price($row['averageBooking']) ?></td>
                    <td><strong><?= format_price($row['revenue']) ?></strong></td>
                  </tr>
<?php endforeach; ?>
<?php if ($monthlyRevenue === []): ?>
                  <tr><td colspan="6" class="empty-cell">No bookings in this period</td></tr>
<?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="dash-grid">
            <div class="panel">
              <div class="panel-head"><h2>Top adventures by revenue</h2></div>
              <div class="table-wrap">
                <table class="table-nowrap report-table">
                  <thead><tr><th>Trip</th><th>Activity</th><th>Bookings</th><th>Travellers</th><th>Rating</th><th>Revenue</th></tr></thead>
                  <tbody>
<?php foreach ($topAdventures as $row): ?>
                    <tr>
                      <td><a href="<?= url('pages/details.php?id=' . $row['id']) ?>"><?= e($row['title']) ?></a></td>
                      <td><?= e($row['category']) ?></td>
                      <td><?= $row['bookings'] ?></td>
                      <td><?= $row['travellers'] ?></td>
                      <td><?= $row['rating'] === null ? '—' : number_format($row['rating'], 1) . ' ★' ?></td>
                      <td><strong><?= format_price($row['revenue']) ?></strong></td>
                    </tr>
<?php endforeach; ?>
<?php if ($topAdventures === []): ?>
                    <tr><td colspan="6" class="empty-cell">No confirmed bookings in this period</td></tr>
<?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="panel">
              <div class="panel-head"><h2>Not booked in this period</h2></div>
<?php if ($adventuresWithoutBookings === []): ?>
              <p class="empty-note">Every adventure has at least one booking. 🎉</p>
<?php else: ?>
              <ul class="plain-list">
<?php foreach ($adventuresWithoutBookings as $row): ?>
                <li><a href="<?= url('pages/details.php?id=' . $row['id']) ?>"><?= e($row['title']) ?></a> <span class="muted small"><?= e($row['region']) ?> · <?= format_price($row['price']) ?></span></li>
<?php endforeach; ?>
              </ul>
<?php endif; ?>
            </div>
          </div>

          <div class="panel">
            <div class="panel-head"><h2>Activities</h2><span class="muted small">every category, also without bookings</span></div>
            <div class="table-wrap">
              <table class="table-nowrap report-table">
                <thead><tr><th>Activity</th><th>Adventures</th><th>Average price</th><th>Bookings</th><th>Cancelled</th><th>Revenue</th></tr></thead>
                <tbody>
<?php foreach ($categoryPerformance as $row): ?>
                  <tr>
                    <td><?= e($row['category']) ?></td>
                    <td><?= $row['adventures'] ?></td>
                    <td><?= $row['averagePrice'] === null ? '—' : format_price($row['averagePrice']) ?></td>
                    <td><?= $row['bookings'] ?></td>
                    <td><?= $row['cancelRate'] === null ? '—' : $row['cancelRate'] . ' %' ?></td>
                    <td><strong><?= format_price($row['revenue']) ?></strong></td>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="dash-grid">
            <div class="panel">
              <div class="panel-head"><h2>Best customers</h2><span class="muted small">spent more than the average customer</span></div>
              <div class="table-wrap">
                <table class="table-nowrap report-table">
                  <thead><tr><th>Customer</th><th>Trips</th><th>Last trip</th><th>Spent</th></tr></thead>
                  <tbody>
<?php foreach ($topCustomers as $row): ?>
                    <tr>
                      <td><?= e($row['customer']) ?><br><span class="muted small"><?= e($row['email']) ?></span></td>
                      <td><?= $row['trips'] ?></td>
                      <td><?= format_date($row['lastTrip']) ?></td>
                      <td><strong><?= format_price($row['spent']) ?></strong></td>
                    </tr>
<?php endforeach; ?>
<?php if ($topCustomers === []): ?>
                    <tr><td colspan="4" class="empty-cell">Not enough bookings in this period</td></tr>
<?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="panel">
              <div class="panel-head"><h2>Regions</h2><span class="muted small">all time</span></div>
              <div class="table-wrap">
                <table class="table-nowrap report-table">
                  <thead><tr><th>Region</th><th>Trips</th><th>From</th><th>Bookings</th></tr></thead>
                  <tbody>
<?php foreach ($regionSummary as $row): ?>
                    <tr>
                      <td><?= e($row['region']) ?></td>
                      <td><?= $row['adventures'] ?></td>
                      <td><?= $row['cheapest'] === null ? '—' : format_price($row['cheapest']) ?></td>
                      <td><?= $row['bookings'] ?></td>
                    </tr>
<?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <p class="muted small">How each report is counted: see docs/SQL_QUERIES.md. Revenue = confirmed and completed bookings.</p>
        </section>

        <!-- ================= Settings ================= -->
        <section class="admin-section" id="settings" hidden>
          <div class="admin-title"><h1>Settings</h1></div>
          <div class="panel">
            <div class="panel-head"><h2>Demo data</h2></div>
            <p class="muted">All data is kept in the PostgreSQL database. If something gets messy while testing, you can put back the original adventures, users, bookings and reviews (it runs database/seed.sql again).</p>
            <button type="button" class="btn btn-danger" id="reset-data">Reset demo data</button>
          </div>
        </section>
      </div>
    </div>

    <!-- ================= Add / edit adventure (one form for both) ================= -->
    <dialog id="adventure-dialog" aria-labelledby="dialog-title">
      <form id="adventure-form" novalidate>
        <div class="dialog-head">
          <h2 id="dialog-title">Add adventure</h2>
          <button type="button" class="close-btn" data-close-dialog aria-label="Close">&times;</button>
        </div>
        <div class="dialog-body">
          <div class="alert alert-error" id="adventure-alert" role="alert" hidden></div>

          <div class="field">
            <label for="a-title">Title</label>
            <input type="text" id="a-title" name="title" maxlength="60">
            <p class="field-error"></p>
          </div>
          <div class="field-row">
            <div class="field">
              <label for="a-location">Location</label>
              <input type="text" id="a-location" name="location" placeholder="e.g. Charyn National Park">
              <p class="field-error"></p>
            </div>
            <div class="field">
              <label for="a-region">Region</label>
              <select id="a-region" name="regionId">
                <option value="">Choose...</option>
<?php foreach ($regions as $region): ?>
                <option value="<?= $region['id'] ?>"><?= e($region['name']) ?></option>
<?php endforeach; ?>
              </select>
              <p class="field-error"></p>
            </div>
          </div>
          <div class="field-row">
            <div class="field">
              <label for="a-category">Activity</label>
              <select id="a-category" name="category">
                <option value="">Choose...</option>
<?php foreach ($categories as $category): ?>
                <option value="<?= e($category['code']) ?>"><?= e($category['name']) ?></option>
<?php endforeach; ?>
              </select>
              <p class="field-error"></p>
            </div>
            <div class="field">
              <label for="a-difficulty">Difficulty</label>
              <select id="a-difficulty" name="difficulty">
                <option value="">Choose...</option>
<?php foreach (Labels::DIFFICULTY as $value => $label): ?>
                <option value="<?= $value ?>"><?= $label ?></option>
<?php endforeach; ?>
              </select>
              <p class="field-error"></p>
            </div>
          </div>
          <div class="field-row three">
            <div class="field">
              <label for="a-days">Days</label>
              <input type="number" id="a-days" name="days" min="1" max="14">
              <p class="field-error"></p>
            </div>
            <div class="field">
              <label for="a-price">Price per person, ₸</label>
              <input type="number" id="a-price" name="price" min="1000" step="500">
              <p class="field-error"></p>
            </div>
            <div class="field">
              <label for="a-group">Places per date</label>
              <input type="number" id="a-group" name="groupMax" min="1" max="40">
              <p class="field-error"></p>
            </div>
          </div>
          <fieldset class="field">
            <legend class="field-label">Season (months when it runs)</legend>
            <div class="checkbox-grid">
<?php foreach (Labels::MONTHS_SHORT as $index => $month): ?>
              <label class="check"><input type="checkbox" name="months" value="<?= $index + 1 ?>"> <?= $month ?></label>
<?php endforeach; ?>
            </div>
            <p class="field-error"></p>
          </fieldset>
          <fieldset class="field">
            <legend class="field-label">Good for</legend>
            <div class="checkbox-grid cols-4">
<?php foreach (Labels::GROUP_TYPES as $value => $label): ?>
              <label class="check"><input type="checkbox" name="groupTypes" value="<?= $value ?>"> <?= $label ?></label>
<?php endforeach; ?>
            </div>
            <p class="field-error"></p>
          </fieldset>
          <div class="field">
            <label for="a-short">Short description (for the card)</label>
            <input type="text" id="a-short" name="short" maxlength="160">
            <p class="field-error"></p>
          </div>
          <div class="field">
            <label for="a-description">Full description</label>
            <textarea id="a-description" name="description" maxlength="3000"></textarea>
            <p class="field-error"></p>
          </div>
          <div class="field">
            <label for="a-includes">What's included <span class="optional">(one per line)</span></label>
            <textarea id="a-includes" name="includes" class="textarea-short"></textarea>
            <p class="field-error"></p>
          </div>
          <div class="field">
            <label for="a-image">Photo link</label>
            <input type="text" id="a-image" name="image" placeholder="images/adventures/charyn.jpg or https://...">
            <p class="field-hint">Or upload a file instead:</p>
            <input type="file" name="imageFile" accept="image/*" aria-label="Upload photo">
            <img id="image-preview" class="image-preview" alt="" hidden>
            <p class="field-error"></p>
          </div>
        </div>
        <div class="dialog-foot">
          <button type="button" class="btn btn-ghost" data-close-dialog>Cancel</button>
          <button type="submit" class="btn btn-primary">Save</button>
        </div>
      </form>
    </dialog>
  </main>
