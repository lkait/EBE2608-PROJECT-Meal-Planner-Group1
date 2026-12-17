/* ========== Label fit: every list of labels shows the labels that fit its lines, then "+ N" for the rest ========== */

// The pieces of a list of labels: its chips, its "+ N" button, & the lines it may fill. Returns null for a list with no labels.
function readLabelList(list) {
  const more = list.querySelector(":scope > .chip-more");   // The "+ N" button, which the server writes for each list.
  if (more === null) {
    return null;
  }
  return {list: list, more: more, chips: Array.from(list.querySelectorAll(":scope > .chip-item")), lines: parseInt(list.dataset.fitLines, 10) || 1};
}

// Fits many lists at once. All lists are changed together & all sizes are read together, so the browser lays the page out twice in all, not twice for each list.
function fitLabelLists(lists) {
  const jobs = lists.map(readLabelList).filter(function (job) {
    return job !== null;
  });

  // Step 1, writes only: every chip is shown at its own width, the button is hidden, & the list is set to its 1 line (or to wrap, for a list of several lines).
  jobs.forEach(function (job) {
    job.list.classList.add(job.lines > 1 ? "chip-fit-lines" : "chip-fit");
    job.list.classList.remove("chip-cut");
    job.chips.forEach(function (chip) {
      chip.classList.remove("d-none");
    });
    job.more.classList.add("d-none");
  });

  // Step 2, reads only: the line's width, the gap, & the place of every chip. A list that is not on screen has no width & waits for its next resize.
  const buttonStyle = jobs.length > 0 ? getComputedStyle(jobs[0].more) : null;
  const measure = document.createElement("canvas").getContext("2d");   // Measures the text of a "+ N" button without showing it.
  if (buttonStyle !== null) {
    measure.font = buttonStyle.fontWeight + " " + buttonStyle.fontSize + " " + buttonStyle.fontFamily;
  }
  const buttonSpace = buttonStyle === null ? 0 : parseFloat(buttonStyle.paddingLeft) + parseFloat(buttonStyle.paddingRight) + parseFloat(buttonStyle.borderLeftWidth) + parseFloat(buttonStyle.borderRightWidth);   // The button's width apart from its text.
  const buttonWidth = function (count) {
    return measure.measureText("+ " + count).width + buttonSpace;
  };

  const sized = jobs.filter(function (job) {
    job.buttonWidth = buttonWidth;
    job.line = job.list.clientWidth;
    return job.line > 0 && job.chips.length > 0;
  });
  sized.forEach(function (job) {
    job.gap = parseFloat(getComputedStyle(job.list).columnGap) || 0;
    const listLeft = job.list.getBoundingClientRect().left;
    job.places = job.chips.map(function (chip) {
      const rect = chip.getBoundingClientRect();
      return {right: rect.right - listLeft, top: Math.round(rect.top), width: rect.width};
    });
  });

  // Step 3, no page access: how many chips stay in each list.
  sized.forEach(function (job) {
    job.shown = chipsThatFit(job, buttonWidth);
  });

  // Step 4, writes only: hides the other chips & writes the button.
  sized.forEach(writeFit);

  // Step 5, one read for every list at once: a list whose chips & button are still wider than its line loses one more chip, & is checked again.
  for (let pass = 0; pass < 4; pass++) {
    const wide = sized.filter(function (job) {
      return job.lines === 1 && job.shown > 1 && job.shown < job.chips.length && job.list.scrollWidth > job.list.clientWidth + 1;
    });
    if (wide.length === 0) {
      break;
    }
    wide.forEach(function (job) {
      job.shown -= 1;
      writeFit(job);
    });
  }
}

// How many chips of a list stay: all of them when they fit, else the most that fit with the "+ N" button after them, & at least the first.
function chipsThatFit(job, buttonWidth) {
  const count = job.chips.length;
  const tops = Array.from(new Set(job.places.map(function (place) { return place.top; }))).sort(function (a, b) { return a - b; });   // The tops of the lines, from the first.
  const lineOf = function (index) {
    return job.lines === 1 ? 0 : tops.indexOf(job.places[index].top);
  };
  const endOf = function (index) {
    if (job.lines === 1) {
      return job.places.slice(0, index + 1).reduce(function (sum, place) { return sum + place.width; }, 0) + job.gap * index;   // One line: the chips' widths & the gaps between them.
    }
    return job.places[index].right;
  };

  if (job.lines === 1 ? endOf(count - 1) <= job.line : lineOf(count - 1) < job.lines) {
    return count;   // Every label fits: no "+ N".
  }
  for (let shown = count - 1; shown >= 1; shown--) {
    if (lineOf(shown - 1) >= job.lines) {
      continue;   // These chips need more lines than the list may fill.
    }
    const sameLine = endOf(shown - 1) + job.gap + buttonWidth(count - shown) <= job.line;   // The button fits after the last chip.
    const nextLine = job.lines > 1 && lineOf(shown - 1) + 1 < job.lines;                    // Or it starts a new line that the list may fill.
    if (sameLine || nextLine) {
      return shown;
    }
  }
  return 1;   // The first chip stays, even when it is cut.
}

// Shows the first "shown" chips of a list & writes the "+ N" button after them, or hides the button when every chip shows. A single first chip that is wider than the line, or wider than the line less the "+ N" button, is cut with "…" by the page's styles, so the button always shows whole.
function writeFit(job) {
  job.chips.forEach(function (chip, index) {
    chip.classList.toggle("d-none", index >= job.shown);
  });
  const hidden = job.chips.length - job.shown;   // How many chips are not shown.
  job.more.classList.toggle("d-none", hidden === 0);
  if (hidden > 0) {
    job.more.textContent = "+ " + hidden;
  }
  const buttonRoom = hidden > 0 ? job.gap + job.buttonWidth(hidden) : 0;   // The room that the button takes after the first chip.
  job.list.classList.toggle("chip-cut", job.lines === 1 && job.shown === 1 && job.places[0].width + buttonRoom > job.line);
}

// On load, & whenever a list changes its width (a resize, a menu opening), fits the lists that changed together. A list whose width is the same as at its last fit is left alone.
const fitWidths = new Map();   // The width of each list at its last fit.
const fitObserver = new ResizeObserver(function (entries) {
  const changed = entries.map(function (entry) {
    return entry.target;
  }).filter(function (list) {
    const width = list.clientWidth;
    const same = fitWidths.get(list) === width;
    fitWidths.set(list, width);
    return !same;
  });
  if (changed.length > 0) {
    fitLabelLists(changed);
  }
});
const allLabelLists = Array.from(document.querySelectorAll("[data-fit-chips]"));   // Every list of labels of the page.
allLabelLists.forEach(function (list) {
  fitObserver.observe(list);
});

// When the page's font loads after the first fit, the chips have other widths: fits every list again, once.
if (document.fonts.status !== "loaded") {
  document.fonts.ready.then(function () {
    fitLabelLists(allLabelLists);
  });
}
