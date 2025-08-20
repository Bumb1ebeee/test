<?php
// Данные базы знаний
$database = [
  'Тема 1' => [
    'Подтема 1.1' => 'Некий текст, привязанный к Подтеме 1.1',
    'Подтема 1.2' => 'Некий текст, привязанный к Подтеме 1.2',
    'Подтема 1.3' => 'Некий текст, привязанный к Подтеме 1.3',
  ],
  'Тема 2' => [
    'Подтема 2.1' => 'Некий текст, привязанный к Подтеме 2.1',
    'Подтема 2.2' => 'Некий текст, привязанный к Подтеме 2.2',
    'Подтема 2.3' => 'Некий текст, привязанный к Подтеме 2.3',
  ]
];

// Начальные значения
$defaultTopic = 'Тема 1';
$defaultSubtopic = 'Подтема 1.1';
$defaultContent = $database[$defaultTopic][$defaultSubtopic];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>База знаний</title>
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
  </style>
</head>
<body>

<table class="table">
  <thead>
  <tr>
    <th>Тема</th>
    <th>Подтема</th>
    <th>Содержимое</th>
  </tr>
  </thead>
  <tbody>
  <tr>
    <!-- Темы -->
    <td style="width: 25%;">
      <div id="topics" class="scrollable">
        <?php foreach (array_keys($database) as $topic): ?>
          <div
            class="item topic <?= $topic === $defaultTopic ? 'selected' : '' ?>"
            data-topic="<?= htmlspecialchars($topic) ?>"
          >
            <?= htmlspecialchars($topic) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </td>

    <!-- Подтемы -->
    <td style="width: 25%;">
      <div id="subtopics">
        <?php foreach ($database[$defaultTopic] as $sub => $text): ?>
          <div
            class="item subtopic"
            data-subtopic="<?= htmlspecialchars($sub) ?>"
            data-content="<?= htmlspecialchars($text, ENT_QUOTES) ?>"
          >
            <?= htmlspecialchars($sub) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </td>

    <!-- Содержимое -->
    <td style="width: 50%;">
      <div id="content-area">
        <?= htmlspecialchars($defaultContent) ?>
      </div>
    </td>
  </tr>
  </tbody>
</table>

<script>
  const database = <?= json_encode($database) ?>;

  // Текущая тема
  let currentTopic = 'Тема 1';

  // Функция обновления подтем
  function updateSubtopics(topic) {
    const subtopicsContainer = document.getElementById('subtopics');
    subtopicsContainer.innerHTML = ''; // Очищаем

    const subtopics = database[topic];
    for (const sub in subtopics) {
      const el = document.createElement('div');
      el.className = 'item subtopic';
      el.dataset.subtopic = sub;
      el.dataset.content = subtopics[sub];
      el.textContent = sub;

      el.onclick = function () {
        // Снимаем выделение
        document.querySelectorAll('.subtopic').forEach(s => s.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('content-area').textContent = this.dataset.content;
      };

      subtopicsContainer.appendChild(el);
    }

    if (subtopicsContainer.children.length > 0) {
      subtopicsContainer.children[0].click();
    }
  }

  // Обработчик клика по темам
  document.getElementById('topics').addEventListener('click', function(e) {
    const topicEl = e.target.closest('.topic');
    if (!topicEl || topicEl.dataset.topic === currentTopic) return;

    // Обновляем текущую тему
    currentTopic = topicEl.dataset.topic;

    // Обновляем выделение
    document.querySelectorAll('.topic').forEach(t => t.classList.remove('selected'));
    topicEl.classList.add('selected');

    // Обновляем подтемы
    updateSubtopics(currentTopic);
  });

  // Инициализация при загрузке
  document.addEventListener('DOMContentLoaded', function() {
    // Убедимся, что начальная тема выделена
    const initialTopic = document.querySelector('.topic.selected');
    if (!initialTopic) {
      document.querySelector('.topic').classList.add('selected');
    }

    // Устанавливаем начальные подтемы
    updateSubtopics(currentTopic);
  });
</script>

</body>
</html>