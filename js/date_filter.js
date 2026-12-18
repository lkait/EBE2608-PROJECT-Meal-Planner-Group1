/* ========== Date filter: the month calendars & the End Date column of the Date filter's menu ========== */

// Each Date filter is a box with "data-date-filter" that holds the switch (name "date_mode"), the date fields (names "date" & "date_to"), the column of the End Date ("data-date-end"), the message under each field ("data-date-error"), the label of the first field ("data-date-label"), & the 2 boxes of the calendars ("data-date-calendar" = "start" or "end"). The page loads this file with defer, after "week_tools.js", which holds addDays(). Without this file the menu & both fields stay open (the page's style for no scripts).

const MONTH_NAMES = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
const WEEKDAY_SHORT = ["Mo", "Tu", "We", "Th", "Fr", "Sa", "Su"];
const MONTH_SHORT = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];   // The 3 letters of a month in the fields, like "19 Dec 2026".

// On call with a field's text like "19 Dec 2026" (the month in any capitals) or "2026-12-19", returns the day as "2026-12-19", or "" when the text is not a real day. The server checks the text again.
function parseDay(text) {
  const iso = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text.trim());
  const typed = /^(\d{1,2}) ([A-Za-z]{3}) (\d{4})$/.exec(text.trim());
  let year, month, day;
  if (iso !== null) {
    [year, month, day] = [Number(iso[1]), Number(iso[2]), Number(iso[3])];
  } else if (typed !== null) {
    [year, month, day] = [Number(typed[3]), MONTH_SHORT.map((name) => name.toLowerCase()).indexOf(typed[2].toLowerCase()) + 1, Number(typed[1])];
  } else {
    return "";
  }
  const check = new Date(Date.UTC(year, month - 1, day));
  const isReal = month >= 1 && check.getUTCFullYear() === year && check.getUTCMonth() === month - 1 && check.getUTCDate() === day;
  return isReal ? String(year).padStart(4, "0") + "-" + String(month).padStart(2, "0") + "-" + String(day).padStart(2, "0") : "";
}

// On call with a day as "2026-12-19", returns the text the fields show, like "19 Dec 2026".
function formatDay(day) {
  return day.slice(8, 10) + " " + MONTH_SHORT[Number(day.slice(5, 7)) - 1] + " " + day.slice(0, 4);
}

// On call with a Date filter's box, connects its switch, its fields, & its 2 calendars: The End Date column shows for Between only, a click on a day fills its field, typing moves the field's calendar to the day, in Between the days that would put the end before the start are greyed, a wrong order, an unreadable day, & an empty Between field get a message, & the filter is not sent while any message shows.
function connectDateFilter(box) {
  const dateField = box.querySelector('[name="date"]');
  const endField = box.querySelector('[name="date_to"]');
  const endColumn = box.querySelector("[data-date-end]");
  const menu = box.querySelector(".date-menu");
  const startLabel = box.querySelector("[data-date-label]");
  const modeInputs = box.querySelectorAll('[name="date_mode"]');
  const calendars = {start: box.querySelector('[data-date-calendar="start"]'), end: box.querySelector('[data-date-calendar="end"]')};   // The box of each calendar.
  const fields = {start: dateField, end: endField};                                                                                          // The field of each calendar.
  const errors = {start: dateField.parentElement.querySelector("[data-date-error]"), end: endField.parentElement.querySelector("[data-date-error]")};   // The message under each field.
  const today = new Date().toISOString().slice(0, 10);
  const shownMonths = {                                                                                                                      // The month on show in each calendar, as "2026-12".
    start: (parseDay(dateField.value) || today).slice(0, 7),
    end: (parseDay(endField.value) || parseDay(dateField.value) || today).slice(0, 7),
  };
  let lastTyped = "end";   // The field typed in last, which gets the message for days the wrong way round.
  const lastRead = {start: parseDay(dateField.value), end: parseDay(endField.value)};   // The last day each field could be read as, which greys the other calendar while a day is being typed.
  let isPressingCalendar = false;   // True from a press on a calendar until its click, so leaving a field for a day never shows a message that would move the day away.
  const isChecked = {start: false, end: false};   // True once a field was left or the filter was sent, so an unreadable or empty field gets its message only then.

  // On call, returns the chosen way of the switch: "on", "until", "from", or "between".
  function chosenMode() {
    return box.querySelector('[name="date_mode"]:checked').value;
  }

  // On call with "start" or "end", draws that calendar: the arrows & the month's name, the weekdays, & the days. The chosen day is marked, & in Between the days that would put the end before the start are greyed & can't be pressed, except the field's own chosen day.
  function drawCalendar(kind) {
    const calendar = calendars[kind];
    const startDay = lastRead.start;   // The day the other calendar's greying starts from: the Start Date's last readable day.
    const endDay = lastRead.end;       // The End Date's last readable day.
    const chosenDay = parseDay(fields[kind].value);   // This field's own day, or "" while it is not a real day.
    const isBetween = chosenMode() === "between";
    calendar.replaceChildren();

    const head = document.createElement("div");
    head.className = "date-calendar-head";
    for (const step of [-1, 1]) {
      const arrow = document.createElement("button");
      arrow.type = "button";
      arrow.className = "btn btn-outline-secondary btn-sm";
      arrow.textContent = step === -1 ? "‹" : "›";
      arrow.setAttribute("aria-label", step === -1 ? "Previous month" : "Next month");
      arrow.addEventListener("click", function () {
        const moved = new Date(shownMonths[kind] + "-01T12:00:00Z");
        moved.setUTCMonth(moved.getUTCMonth() + step);
        shownMonths[kind] = moved.toISOString().slice(0, 7);
        drawCalendar(kind);
      });
      head.append(arrow);
    }
    const title = document.createElement("strong");
    title.textContent = MONTH_NAMES[Number(shownMonths[kind].slice(5, 7)) - 1] + " " + shownMonths[kind].slice(0, 4);
    head.insertBefore(title, head.lastChild);
    calendar.append(head);

    const grid = document.createElement("div");
    grid.className = "date-calendar-grid";
    for (const name of WEEKDAY_SHORT) {
      const cell = document.createElement("span");
      cell.className = "date-calendar-weekday";
      cell.textContent = name;
      grid.append(cell);
    }
    const first = shownMonths[kind] + "-01";
    const offset = (new Date(first + "T12:00:00Z").getUTCDay() + 6) % 7;   // The days from the Monday before to the 1st.
    const daysInMonth = new Date(Date.UTC(Number(shownMonths[kind].slice(0, 4)), Number(shownMonths[kind].slice(5, 7)), 0)).getUTCDate();
    const rows = Math.ceil((offset + daysInMonth) / 7);
    for (let i = 0; i < rows * 7; i++) {
      const day = addDays(first, i - offset);
      const button = document.createElement("button");
      button.type = "button";
      button.className = "date-day" + (day.slice(0, 7) === shownMonths[kind] ? "" : " date-day-other");
      if (day === chosenDay) {
        button.classList.add("date-day-chosen");
      }
      const isOff = isBetween && day !== chosenDay && ((kind === "start" && endDay !== "" && day > endDay) || (kind === "end" && startDay !== "" && day < startDay));   // True for a day that would put the end before the start.
      if (isOff) {
        button.disabled = true;
        button.classList.add("date-day-off");
      }
      button.dataset.day = day;
      button.textContent = String(Number(day.slice(8, 10)));
      grid.append(button);
    }
    calendar.append(grid);
  }

  // On call, returns the message of one field, or "": A day that can't be read (once checked), an empty field in Between (once checked), or, under the field typed last, Between days the wrong way round.
  function fieldMessage(kind) {
    const isBetween = chosenMode() === "between";
    const text = fields[kind].value.trim();
    const day = parseDay(fields[kind].value);
    const isUsed = kind === "start" || isBetween;   // The End Date counts only in Between.
    if (isUsed && isChecked[kind] && text !== "" && day === "") {
      return "⚠ Please enter a date, like 19 Dec 2026.";
    }
    if (isBetween && isChecked[kind] && text === "") {
      return kind === "start" ? "⚠ Please enter a Start Date." : "⚠ Please enter an End Date.";
    }
    const startDay = parseDay(dateField.value);
    const endDay = parseDay(endField.value);
    const isWrong = isBetween && startDay !== "" && endDay !== "" && startDay > endDay;   // True when the start is after the end.
    if (isWrong && kind === lastTyped) {
      return kind === "start" ? "⚠ Please enter a Start Date on or before the End Date." : "⚠ Please enter an End Date on or after the Start Date.";
    }
    return "";
  }

  // On call, shows each field's message under it & marks the field, or takes the message away: Returns true while any message shows.
  function showMessages() {
    let hasMessage = false;
    for (const kind of ["start", "end"]) {
      const message = fieldMessage(kind);
      fields[kind].classList.toggle("is-invalid", message !== "");
      errors[kind].classList.toggle("d-block", message !== "");
      errors[kind].textContent = message;
      hasMessage = hasMessage || message !== "";
    }
    return hasMessage;
  }

  // On call, draws both calendars again, shows the fields' messages, & lets the open menu find its place again, since its size can change.
  function drawBoth() {
    drawCalendar("start");
    drawCalendar("end");
    showMessages();
    const dropdown = bootstrap.Dropdown.getInstance(box.querySelector("[data-bs-toggle='dropdown']"));   // Bootstrap's dropdown of the menu, once it was opened.
    if (dropdown !== null) {
      dropdown.update();
    }
  }

  // On call, shows the End Date column & the wider menu for Between only, names the first field, & draws the calendars.
  function showMode() {
    const isBetween = chosenMode() === "between";
    endColumn.classList.toggle("d-none", !isBetween);
    menu.classList.toggle("date-menu-between", isBetween);
    startLabel.textContent = isBetween ? "Start Date" : "Date";
    shownMonths.end = (parseDay(endField.value) || parseDay(dateField.value) || today).slice(0, 7);
    drawBoth();
  }

  // On a click on a day of a calendar, fills that calendar's field with the day.
  for (const kind of ["start", "end"]) {
    calendars[kind].addEventListener("click", function (event) {
      const button = event.target.closest("[data-day]");
      if (button === null) {
        return;   // The click was on an arrow or a weekday.
      }
      fields[kind].value = formatDay(button.dataset.day);
      shownMonths[kind] = button.dataset.day.slice(0, 7);
      lastRead[kind] = button.dataset.day;
      lastTyped = kind;
      drawBoth();
    });
  }

  // On typing a day in a field, moves that field's calendar to the day, marks it, & checks the order.
  for (const kind of ["start", "end"]) {
    fields[kind].addEventListener("input", function () {   // Each key typed & a pasted day: never "change", which fires as a mouse press leaves the field & the redraw would take the day button away.
      const typed = parseDay(fields[kind].value);   // The typed day, or "" while it is not a real day yet.
      if (typed !== "") {
        shownMonths[kind] = typed.slice(0, 7);
        lastRead[kind] = typed;
        isChecked[kind] = false;   // A field that reads again gets its next unreadable or empty message only when it is left again.
      }
      if (fields[kind].value.trim() === "") {
        lastRead[kind] = "";   // An emptied field holds no day, so the other calendar is free again.
      }
      lastTyped = kind;
      drawBoth();
    });

    // On leaving a field, checks it: An unreadable day, or an empty field in Between, gets its message, except when a calendar of the filter was pressed, since its click fills a field.
    fields[kind].addEventListener("focusout", function () {
      if (isPressingCalendar) {
        return;
      }
      isChecked[kind] = true;
      showMessages();
    });
  }

  // On a press in the filter, notes whether it is on a calendar, & on the click that ends it, clears the note.
  box.addEventListener("pointerdown", function (event) {
    isPressingCalendar = event.target.closest("[data-date-calendar]") !== null;
  });
  box.addEventListener("click", function () {
    isPressingCalendar = false;
  });

  // On a send of the filter (Apply, or Enter in a field), checks both fields: While a message shows, stops the send, opens the menu, & puts the cursor in the first field with a message. Without scripts the server turns a wrong order round instead.
  dateField.form.addEventListener("submit", function (event) {
    isChecked.start = true;
    isChecked.end = true;
    if (!showMessages()) {
      return;
    }
    event.preventDefault();
    bootstrap.Dropdown.getOrCreateInstance(box.querySelector("[data-bs-toggle='dropdown']")).show();
    (fields.start.classList.contains("is-invalid") ? fields.start : fields.end).focus();
  });

  for (const input of modeInputs) {
    input.addEventListener("change", showMode);
  }
  showMode();
}

for (const box of document.querySelectorAll("[data-date-filter]")) {
  connectDateFilter(box);
}
