<?php
// Подключение к базе SQLite
$dbFile = 'database.sqlite';
$pdo = new PDO("sqlite:$dbFile");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Создание таблиц, если их ещё нет
// Таблица для сделок
$pdo->exec("CREATE TABLE IF NOT EXISTS deals (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    amount TEXT
)");

// Таблица для контактов
$pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
    id INTEGER PRIMARY KEY,
    first_name TEXT NOT NULL,
    last_name TEXT
)");

// Таблица для связей
$pdo->exec("CREATE TABLE IF NOT EXISTS deal_contact (
    deal_id INTEGER,
    contact_id INTEGER,
    FOREIGN KEY (deal_id) REFERENCES deals(id),
    FOREIGN KEY (contact_id) REFERENCES contacts(id),
    PRIMARY KEY (deal_id, contact_id)
)");

$currentMenu = $_GET['menu'] ?? 'deals';

$editMode = false;
if (isset($_GET['edit']) || ($_GET['id'] ?? '') == 'new') {
  $editMode = true;
}

$currentId = $_GET['id'] ?? null;

$error = null;

// Загрузка сделок
$stmt = $pdo->query("SELECT * FROM deals ORDER BY name");
$deals = $stmt->fetchAll();

// Загрузка связанных контактов
foreach ($deals as &$deal) {
  $stmt = $pdo->prepare("SELECT c.id, c.first_name, c.last_name FROM contacts c
                           JOIN deal_contact dc ON c.id = dc.contact_id
                           WHERE dc.deal_id = ?");
  $stmt->execute([$deal['id']]);
  $deal['contacts'] = $stmt->fetchAll();
}

// Загрузка контактов
$stmt = $pdo->query("SELECT * FROM contacts ORDER BY first_name");
$contacts = $stmt->fetchAll();

// Загрузка связанных сделок
foreach ($contacts as &$contact) {
  $stmt = $pdo->prepare("SELECT d.id, d.name FROM deals d
                           JOIN deal_contact dc ON d.id = dc.deal_id
                           WHERE dc.contact_id = ?");
  $stmt->execute([$contact['id']]);
  $contact['deals'] = $stmt->fetchAll();
}

if ($currentMenu == 'contacts') {
  $items = $contacts;
} else {
  $items = $deals;
}

$currentItem = null;

// создание нового элемента
if ($currentId == 'new') {
  if ($currentMenu == 'deals') {
    $currentItem = [
      'id' => 'new',
      'name' => '',
      'amount' => '',
      'contacts' => []
    ];
  } else {
    $currentItem = [
      'id' => 'new',
      'first_name' => '',
      'last_name' => '',
      'deals' => []
    ];
  }
}
// Если ID сущ, поиск в списке
elseif ($currentId) {
  foreach ($items as $item) {
    if ($item['id'] == $currentId) {
      $currentItem = $item;
      break;
    }
  }
}

// Обработка формы
if ($_POST['action'] ?? null) {
  $action = $_POST['action'];
  $type = $_POST['type'];
  $id = $_POST['id'] ?? null;

  // Сохранение
  if ($action == 'save') {
    if ($type == 'deal') {
      $name = trim($_POST['name'] ?? '');
      $amount = trim($_POST['amount'] ?? '');

      // Проверка обязательного поля
      if (empty($name)) {
        $error = "Поле 'Наименование' обязательно";
      } else {
        if ($id == 'new') {
          // Создание новой сделки
          $stmt = $pdo->prepare("INSERT INTO deals (name, amount) VALUES (?, ?)");
          $stmt->execute([$name, $amount]);
          $newId = $pdo->lastInsertId();

          // связь с контактами
          foreach ($_POST['contact_ids'] ?? [] as $cid) {
            $pdo->prepare("INSERT OR IGNORE INTO deal_contact (deal_id, contact_id) VALUES (?, ?)")
              ->execute([$newId, $cid]);
          }

          header("Location: ?menu=deals&id=$newId");
          exit;
        } else {
          // Обновление
          $stmt = $pdo->prepare("UPDATE deals SET name = ?, amount = ? WHERE id = ?");
          $stmt->execute([$name, $amount, $id]);

          // Удаление связей
          $pdo->prepare("DELETE FROM deal_contact WHERE deal_id = ?")->execute([$id]);
          // Добавление связей
          foreach ($_POST['contact_ids'] ?? [] as $cid) {
            $pdo->prepare("INSERT OR IGNORE INTO deal_contact (deal_id, contact_id) VALUES (?, ?)")
              ->execute([$id, $cid]);
          }

          header("Location: ?menu=deals&id=$id");
          exit;
        }
      }
    } elseif ($type == 'contact') {
      $firstName = trim($_POST['first_name'] ?? '');
      if (empty($firstName)) {
        $error = "Поле 'Имя' обязательно";
      } else {
        $lastName = trim($_POST['last_name'] ?? '');
        if ($id == 'new') {
          // Создание нового контакта
          $stmt = $pdo->prepare("INSERT INTO contacts (first_name, last_name) VALUES (?, ?)");
          $stmt->execute([$firstName, $lastName]);
          $newId = $pdo->lastInsertId();

          // Добавление связи со сделками
          foreach ($_POST['deal_ids'] ?? [] as $did) {
            $pdo->prepare("INSERT OR IGNORE INTO deal_contact (deal_id, contact_id) VALUES (?, ?)")
              ->execute([$did, $newId]);
          }

          header("Location: ?menu=contacts&id=$newId");
          exit;
        } else {
          // Обновление контакта
          $stmt = $pdo->prepare("UPDATE contacts SET first_name = ?, last_name = ? WHERE id = ?");
          $stmt->execute([$firstName, $lastName, $id]);

          // Удаление связи
          $pdo->prepare("DELETE FROM deal_contact WHERE contact_id = ?")->execute([$id]);
          // Добавление связи
          foreach ($_POST['deal_ids'] ?? [] as $did) {
            $pdo->prepare("INSERT OR IGNORE INTO deal_contact (deal_id, contact_id) VALUES (?, ?)")
              ->execute([$did, $id]);
          }

          header("Location: ?menu=contacts&id=$id");
          exit;
        }
      }
    }
  }

  // Удаление
  if ($action == 'delete') {
    if ($type == 'deal') {
      $pdo->prepare("DELETE FROM deals WHERE id = ?")->execute([$id]);
    } else {
      $pdo->prepare("DELETE FROM contacts WHERE id = ?")->execute([$id]);
    }
    header("Location: ?menu=" . ($type == 'contact' ? 'contacts' : 'deals'));
    exit;
  }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>CRM - Сделки и Контакты</title>
  <style>
      body {
          font-family: Arial, sans-serif;
          margin: 20px;
          background-color: #f7f7f7;
      }

      .table {
          width: 100%;
          border-collapse: collapse;
          background-color: white;
          box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
      }

      .table th {
          background-color: #e0e0e0;
          padding: 12px;
          text-align: center;
          font-weight: bold;
          border: 1px solid #ccc;
      }

      .table td {
          vertical-align: top;
          border: 1px solid #ccc;
          padding: 0;
      }

      .item {
          padding: 10px;
          margin: 2px 0;
          cursor: pointer;
          border-radius: 4px;
          transition: background-color 0.2s;
      }

      .item:hover {
          background-color: #ffffec;
      }

      .item.selected {
          background-color: yellow !important;
          font-weight: bold;
      }

      #content-area {
          padding: 15px;
          min-height: 100px;
          background-color: #f9f9f9;
          border-top: 1px solid #eee;
      }

      /* стили для кнопок и форм */
      .btn {
          display: inline-block;
          margin: 2px;
          padding: 3px 6px;
          font-size: 0.8em;
          border: none;
          border-radius: 3px;
          cursor: pointer;
      }

      .btn.add { background: #4CAF50; color: white; }
      .btn.edit { background: #2196F3; color: white; }
      .btn.delete { background: #f44336; color: white; }
      .btn.save { background: #4CAF50; color: white; }

      .field {
          margin: 8px 0;
      }

      .field label {
          display: inline-block;
          width: 120px;
          font-weight: bold;
      }

      .field input {
          padding: 5px;
          width: 200px;
      }

      .link-table {
          display: flex;
          gap: 10px;
          margin: 5px 0;
      }

      .link-table .col {
          flex: 1;
          border: 1px solid #ddd;
          padding: 5px;
      }

      .link-table .col ul {
          margin: 0;
          padding: 0;
      }

      .link-table .col li {
          list-style: none;
          padding: 3px 0;
      }

      .error {
          color: red;
          font-size: 0.9em;
          margin: 5px 0;
      }
  </style>
</head>
<body>

<table class="table">
  <thead>
  <tr>
    <th>Меню</th>
    <th>Список</th>
    <th>Содержимое</th>
  </tr>
  </thead>
  <tbody>
  <tr>
    <!-- Меню -->
    <td style="width: 25%;">
      <div>
        <div class="item <?= $currentMenu == 'deals' ? 'selected' : '' ?>" onclick="location='?menu=deals'">Сделки</div>
        <div class="item <?= $currentMenu == 'contacts' ? 'selected' : '' ?>" onclick="location='?menu=contacts'">Контакты</div>
        <div style="padding: 10px;">
          <a href="?menu=<?= $currentMenu ?>&id=new&edit=1" class="btn add">+ Создать</a>
        </div>
      </div>
    </td>

    <!-- Список -->
    <td style="width: 25%;">
      <div>
        <?php foreach ($items as $item): ?>
          <div class="item <?= ($currentId && $currentId == $item['id']) ? 'selected' : '' ?>"
               onclick="location='?menu=<?= $currentMenu ?>&id=<?= $item['id'] ?>'">
            <?php if ($currentMenu == 'deals'): ?>
              <?= htmlspecialchars($item['name']) ?>
            <?php else: ?>
              <?= htmlspecialchars($item['first_name'] . ' ' . ($item['last_name'] ?? '')) ?>
            <?php endif; ?>
            <div style="font-size:0.8em;color:#666;">ID: <?= $item['id'] ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </td>

    <!-- Содержимое -->
    <td style="width: 50%;">
      <div id="content-area">
        <?php if ($currentItem): ?>
          <?php if ($editMode): ?>
            <!-- Режим редактирования -->
            <form method="post">
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="type" value="<?= $currentMenu == 'contacts' ? 'contact' : 'deal' ?>">
              <input type="hidden" name="id" value="<?= htmlspecialchars($currentItem['id']) ?>">

              <?php if ($currentMenu == 'deals'): ?>
                <div style="color:#666;font-size:0.9em;">Создание новой сделки</div>
                <div class="field">
                  <label>Наименование</label>
                  <input type="text" name="name" value="<?= htmlspecialchars($currentItem['name'] ?? '') ?>" required>
                </div>
                <div class="field">
                  <label>Сумма</label>
                  <input type="text" name="amount" value="<?= htmlspecialchars($currentItem['amount'] ?? '') ?>">
                </div>
                <div class="field">
                  <label>Контакты</label>
                  <div class="link-table">
                    <div class="col">
                      <ul style="padding:0;">
                        <?php foreach ($contacts as $c): ?>
                          <li>
                            <input type="checkbox" name="contact_ids[]" value="<?= $c['id'] ?>"
                              <?= in_array($c['id'], array_column($currentItem['contacts'] ?? [], 'id')) ? 'checked' : '' ?>>
                            ID: <?= $c['id'] ?>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </div>
                    <div class="col">
                      <ul style="padding:0;">
                        <?php foreach ($contacts as $c): ?>
                          <li><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <div style="color:#666;font-size:0.9em;">Создание нового контакта</div>
                <div class="field">
                  <label>Имя</label>
                  <input type="text" name="first_name" value="<?= htmlspecialchars($currentItem['first_name'] ?? '') ?>" required>
                </div>
                <div class="field">
                  <label>Фамилия</label>
                  <input type="text" name="last_name" value="<?= htmlspecialchars($currentItem['last_name'] ?? '') ?>">
                </div>
                <div class="field">
                  <label>Сделки</label>
                  <div class="link-table">
                    <div class="col">
                      <ul style="padding:0;">
                        <?php foreach ($deals as $d): ?>
                          <li>
                            <input type="checkbox" name="deal_ids[]" value="<?= $d['id'] ?>"
                              <?= in_array($d['id'], array_column($currentItem['deals'] ?? [], 'id')) ? 'checked' : '' ?>>
                            ID: <?= $d['id'] ?>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </div>
                    <div class="col">
                      <ul style="padding:0;">
                        <?php foreach ($deals as $d): ?>
                          <li><?= htmlspecialchars($d['name']) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    </div>
                  </div>
                </div>
              <?php endif; ?>

              <button type="submit" class="btn save">Сохранить</button>
              <button type="button" class="btn edit" onclick="location='?menu=<?= $currentMenu ?>&id=<?= $currentItem['id'] ?>'">Отмена</button>
            </form>
          <?php else: ?>
            <!-- Режим просмотра -->
            <?php if ($currentMenu == 'deals'): ?>
              <div class="field"><b>Наименование:</b> <?= htmlspecialchars($currentItem['name']) ?></div>
              <div class="field"><b>Сумма:</b> <?= htmlspecialchars($currentItem['amount'] ?? '-') ?></div>
              <div class="field"><b>Контакты:</b></div>
              <div class="link-table">
                <div class="col"><b>ID</b></div>
                <div class="col"><b>Имя Фамилия</b></div>
              </div>
              <div class="link-table">
                <div class="col">
                  <?php foreach ($currentItem['contacts'] as $c): ?>
                    <div><?= $c['id'] ?></div>
                  <?php endforeach; ?>
                </div>
                <div class="col">
                  <?php foreach ($currentItem['contacts'] as $c): ?>
                    <div><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="field"><b>Имя:</b> <?= htmlspecialchars($currentItem['first_name']) ?></div>
              <div class="field"><b>Фамилия:</b> <?= htmlspecialchars($currentItem['last_name'] ?? '-') ?></div>
              <div class="field"><b>Сделки:</b></div>
              <div class="link-table">
                <div class="col"><b>ID</b></div>
                <div class="col"><b>Наименование</b></div>
              </div>
              <div class="link-table">
                <div class="col">
                  <?php foreach ($currentItem['deals'] as $d): ?>
                    <div><?= $d['id'] ?></div>
                  <?php endforeach; ?>
                </div>
                <div class="col">
                  <?php foreach ($currentItem['deals'] as $d): ?>
                    <div><?= htmlspecialchars($d['name']) ?></div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <div style="margin-top: 15px;">
              <button class="btn edit" onclick="location='?menu=<?= $currentMenu ?>&id=<?= $currentItem['id'] ?>&edit=1'">Редактировать</button>
              <form method="post" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="type" value="<?= $currentMenu == 'contacts' ? 'contact' : 'deal' ?>">
                <input type="hidden" name="id" value="<?= $currentItem['id'] ?>">
                <button type="submit" class="btn delete" onclick="return confirm('Удалить?')">Удалить</button>
              </form>
            </div>
          <?php endif; ?>

          <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>
        <?php else: ?>
          <p>Выберите элемент из списка.</p>
        <?php endif; ?>
      </div>
    </td>
  </tr>
  </tbody>
</table>

</body>
</html>