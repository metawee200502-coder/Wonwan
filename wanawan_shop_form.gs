/**
 * Google Form ทดสอบการใช้งาน Wonwan: ส่วนร้านค้า (ร้านหนังสือมือสองและสำนักพิมพ์)
 * 5 ภารกิจ + ความง่าย/ความมั่นใจ + SUS 10 ข้อ  พร้อมชีตเก็บผลและแผ่นสรุปอัตโนมัติ
 *
 * วิธีใช้
 *  1) script.google.com > โครงการใหม่ > วางโค้ดนี้ทั้งไฟล์ > แก้ค่า SHOP_CONFIG ด้านล่าง
 *  2) เลือกฟังก์ชัน createShopTestForm > Run (ครั้งแรกต้องกดอนุญาตสิทธิ์)
 *     ดูลิงก์ฟอร์มและชีตผลใน Execution log
 *  3) ระหว่างทดสอบ: ผู้วิจัยเปิดฟอร์มคู่กับผู้ทดสอบ อ่านสถานการณ์ทีละภารกิจ
 *     แล้วกรอกผลของภารกิจนั้น (ผู้วิจัยกรอก) ส่วนความง่ายให้ผู้ทดสอบตอบเอง
 *  4) เก็บข้อมูลครบแล้ว รัน summarizeShopTest เพื่อสร้างแผ่น "สรุป" (n, ร้อยละความสำเร็จ,
 *     ค่าเฉลี่ย (SD) ของความง่าย ความมั่นใจ และ SUS) ใช้กรอกตารางที่ 9 ในบทความได้ทันที
 */

const SHOP_CONFIG = {
  SITE_URL: 'ใส่ลิงก์เว็บไซต์ Wonwan ที่ใช้ทดสอบ',
  TEST_ACCOUNT_NOTE: 'ผู้วิจัยจะแจ้งบัญชีร้านทดสอบให้ก่อนเริ่ม',
  ISBN_FOR_TASK2: 'ใส่เลข ISBN ที่ให้ผู้ทดสอบใช้',
  BOOK_FOR_TASK3: 'ใส่ชื่อหนังสือที่ให้แก้ราคา',
  TRACKING_FOR_TASK4: 'TH0000000000',
};

const SHOP_SUS_ITEMS = [
  'ฉันคิดว่าฉันอยากใช้ระบบนี้บ่อย ๆ',
  'ฉันพบว่าระบบนี้ซับซ้อนโดยไม่จำเป็น',
  'ฉันคิดว่าระบบนี้ใช้งานง่าย',
  'ฉันคิดว่าฉันจะต้องมีผู้เชี่ยวชาญคอยช่วยเพื่อใช้ระบบนี้',
  'ฉันพบว่าฟังก์ชันต่าง ๆ ของระบบนี้ถูกรวมเข้าด้วยกันอย่างดี',
  'ฉันคิดว่าระบบนี้มีความไม่สอดคล้องกันมากเกินไป',
  'ฉันคิดว่าคนส่วนใหญ่จะเรียนรู้การใช้ระบบนี้ได้อย่างรวดเร็ว',
  'ฉันพบว่าระบบนี้ใช้งานยุ่งยากมาก',
  'ฉันรู้สึกมั่นใจมากในการใช้ระบบนี้',
  'ฉันต้องเรียนรู้หลายอย่างก่อนที่จะเริ่มใช้ระบบนี้ได้',
];

// [ชื่อภารกิจ, สถานการณ์ที่อ่านให้ผู้ทดสอบฟัง, เกณฑ์ความสำเร็จ (สำหรับผู้วิจัย)]
function shopTasks_() {
  return [
    ['เข้าสู่หน้าจัดการร้าน',
     'คุณเป็นพนักงานร้าน ให้เข้าสู่ระบบแล้วไปที่หน้าจัดการร้าน',
     'เห็นแดชบอร์ดของร้าน'],
    ['ลงขายหนังสือจากเลข ISBN',
     'ร้านได้หนังสือมาใหม่ 1 เล่ม ให้ลงขายโดยใช้เลข ISBN ' + SHOP_CONFIG.ISBN_FOR_TASK2 + ' กำหนดราคา สภาพ และจำนวน แล้วบันทึก',
     'หนังสือขึ้นในคลังสินค้าพร้อมข้อมูลที่ดึงจาก ISBN'],
    ['แก้ไขราคาและจำนวน',
     'ลูกค้าแจ้งว่าราคาเล่ม "' + SHOP_CONFIG.BOOK_FOR_TASK3 + '" สูงไป ให้ลดราคาลง 20 บาท และเพิ่มจำนวนเป็น 2 เล่ม',
     'ราคาและจำนวนในคลังเปลี่ยนตามที่สั่ง'],
    ['อัปเดตการจัดส่ง',
     'มีคำสั่งซื้อใหม่ ให้ตรวจรายการแล้วอัปเดตว่าจัดส่งแล้ว ใช้เลขพัสดุ ' + SHOP_CONFIG.TRACKING_FOR_TASK4,
     'สถานะคำสั่งซื้อเป็นจัดส่งแล้วและมีเลขพัสดุ'],
    ['ตรวจยอดขายและยอดที่ถอนได้',
     'เจ้าของร้านอยากรู้ยอดขายเดือนนี้และยอดเงินที่ถอนได้ ให้หาตัวเลขทั้งสองค่าแล้วบอกผู้วิจัย',
     'บอกตัวเลขได้ตรงกับหน้าแดชบอร์ดและหน้ารายได้'],
  ];
}

const RESULT_CHOICES = ['สำเร็จด้วยตนเอง', 'สำเร็จโดยมีผู้ช่วย', 'ไม่สำเร็จ'];

function createShopTestForm() {
  const title = 'แบบทดสอบการใช้งาน Wonwan: ส่วนร้านค้า';
  const form = FormApp.create(title);
  form.setDescription(
    'ทดสอบการใช้งานส่วนร้านค้าของเว็บแอปพลิเคชัน Wonwan (ร้านหนังสือมือสองและสำนักพิมพ์) ' +
    'ใช้เวลาประมาณ 10–15 นาที ข้อมูลใช้เพื่อการวิจัยเท่านั้น ไม่ระบุตัวตน และหยุดได้ทุกเมื่อ\n\n' +
    'เว็บไซต์: ' + SHOP_CONFIG.SITE_URL + '\n' + SHOP_CONFIG.TEST_ACCOUNT_NOTE
  ).setProgressBar(true);

  // ส่วนที่ 1 ข้อมูลผู้ทดสอบ
  form.addCheckboxItem().setTitle('การยินยอมเข้าร่วม')
    .setChoiceValues(['ข้าพเจ้ายินยอมเข้าร่วมการทดสอบและให้ใช้ข้อมูลเพื่อการวิจัย']).setRequired(true);
  form.addTextItem().setTitle('รหัสผู้ทดสอบ (ผู้วิจัยแจ้งให้ เช่น S01)').setRequired(true);
  form.addMultipleChoiceItem().setTitle('ท่านเป็นผู้ทดสอบกลุ่มใด')
    .setChoiceValues(['ร้านหนังสือมือสอง', 'สำนักพิมพ์', 'ผู้ขายสินค้าออนไลน์อื่น ๆ', 'นักศึกษา (สวมบทบาทพนักงานร้าน)', 'อื่น ๆ'])
    .setRequired(true);
  form.addMultipleChoiceItem().setTitle('ประสบการณ์ขายสินค้าผ่านแพลตฟอร์มออนไลน์')
    .setChoiceValues(['ไม่เคย', 'เคยบ้าง', 'ทำเป็นประจำ']).setRequired(true);

  // ส่วนที่ 2 ภารกิจ (หน้าละ 1 ภารกิจ)
  const numValid = FormApp.createTextValidation().setHelpText('กรุณากรอกตัวเลข (วินาที)').requireNumber().build();
  shopTasks_().forEach((t, i) => {
    const n = i + 1;
    form.addPageBreakItem().setTitle('ภารกิจที่ ' + n + ': ' + t[0])
      .setHelpText('สถานการณ์: ' + t[1] + '\n\n(สำหรับผู้วิจัย) ถือว่าสำเร็จเมื่อ: ' + t[2]);
    form.addMultipleChoiceItem().setTitle('ภารกิจ ' + n + ' ผล (ผู้วิจัยกรอก)')
      .setChoiceValues(RESULT_CHOICES).setRequired(true);
    form.addTextItem().setTitle('ภารกิจ ' + n + ' เวลาที่ใช้ (วินาที)').setValidation(numValid).setRequired(true);
    form.addScaleItem().setTitle('ภารกิจ ' + n + ' ความง่าย').setBounds(1, 5).setLabels('ยากมาก', 'ง่ายมาก').setRequired(true);
    form.addParagraphTextItem().setTitle('ภารกิจ ' + n + ' จุดที่สับสนหรือติดขัด').setRequired(false);
  });

  // ส่วนที่ 3 ความคิดเห็นโดยรวม
  form.addPageBreakItem().setTitle('ความคิดเห็นโดยรวม');
  form.addScaleItem().setTitle('ความง่ายในการใช้งานโดยรวม').setBounds(1, 5).setLabels('ยากมาก', 'ง่ายมาก').setRequired(true);
  form.addScaleItem().setTitle('ความมั่นใจในการใช้งานระบบด้วยตนเอง').setBounds(1, 5).setLabels('ไม่มั่นใจ', 'มั่นใจมาก').setRequired(true);
  form.addParagraphTextItem().setTitle('ส่วนที่ใช้งานยากที่สุด (ระบุหน้าหรือฟังก์ชัน)').setRequired(false);

  // ส่วนที่ 4 SUS
  form.addPageBreakItem().setTitle('แบบประเมิน System Usability Scale (SUS)')
    .setHelpText('1 = ไม่เห็นด้วยอย่างยิ่ง, 2 = ไม่เห็นด้วย, 3 = เฉย ๆ, 4 = เห็นด้วย, 5 = เห็นด้วยอย่างยิ่ง');
  form.addGridItem().setTitle('SUS')
    .setRows(SHOP_SUS_ITEMS.map((t, i) => (i + 1) + '. ' + t))
    .setColumns(['1', '2', '3', '4', '5']).setRequired(true);
  form.addParagraphTextItem().setTitle('ข้อเสนอแนะเพิ่มเติม').setRequired(false);

  const ss = SpreadsheetApp.create('ผลตอบ: ' + title);
  form.setDestination(FormApp.DestinationType.SPREADSHEET, ss.getId());
  PropertiesService.getScriptProperties().setProperty('shopSheet', ss.getId());
  Logger.log(title + '\n  ฟอร์ม (ส่งให้ผู้ทดสอบ): ' + form.getPublishedUrl() +
    '\n  แก้ไขฟอร์ม: ' + form.getEditUrl() + '\n  ชีตผล: ' + ss.getUrl());
}

// ---------- สรุปผล (รันหลังเก็บข้อมูลครบ) ----------
function summarizeShopTest() {
  const id = PropertiesService.getScriptProperties().getProperty('shopSheet');
  if (!id) throw new Error('ยังไม่ได้รัน createShopTestForm');
  const ss = SpreadsheetApp.openById(id);
  const sh = ss.getSheets().filter(s => s.getName() !== 'สรุป')[0];
  const data = sh.getDataRange().getValues();
  if (data.length < 2) throw new Error('ยังไม่มีผู้ตอบ');
  const hdr = data[0].map(String), rows = data.slice(1).filter(r => r.join('') !== '');
  const col = name => hdr.indexOf(name);
  const taskCols = hdr.map((h, i) => /^ภารกิจ \d+ ผล/.test(h) ? i : -1).filter(i => i >= 0);
  const timeCols = hdr.map((h, i) => /^ภารกิจ \d+ เวลาที่ใช้/.test(h) ? i : -1).filter(i => i >= 0);
  const susCols = hdr.map((h, i) => h.indexOf('SUS [') === 0 ? i : -1).filter(i => i >= 0);

  // ผลรายคน: ไม่สำเร็จถ้ามีภารกิจใดไม่สำเร็จ, มีผู้ช่วยถ้ามีภารกิจใดต้องช่วย, นอกนั้นสำเร็จด้วยตนเอง
  const overall = rows.map(r => {
    const v = taskCols.map(c => r[c]);
    if (v.indexOf('ไม่สำเร็จ') >= 0) return 'ไม่สำเร็จ';
    if (v.indexOf('สำเร็จโดยมีผู้ช่วย') >= 0) return 'สำเร็จโดยมีผู้ช่วย';
    return 'สำเร็จด้วยตนเอง';
  });
  const sus = rows.map(r => susCols.reduce((s, c, i) => s + (i % 2 === 0 ? Number(r[c]) - 1 : 5 - Number(r[c])), 0) * 2.5);
  const ease = rows.map(r => Number(r[col('ความง่ายในการใช้งานโดยรวม')]));
  const conf = rows.map(r => Number(r[col('ความมั่นใจในการใช้งานระบบด้วยตนเอง')]));

  const mean = a => a.reduce((s, x) => s + x, 0) / a.length;
  const sd = a => a.length < 2 ? 0 : Math.sqrt(a.reduce((s, x) => s + Math.pow(x - mean(a), 2), 0) / (a.length - 1));
  const median = a => { const b = a.slice().sort((x, y) => x - y), m = Math.floor(b.length / 2); return b.length % 2 ? b[m] : (b[m - 1] + b[m]) / 2; };
  const fmt = (a, d) => mean(a).toFixed(d) + ' (' + sd(a).toFixed(d) + ')';
  const n = rows.length;
  const pct = k => { const c = overall.filter(x => x === k).length; return c + ' (' + (100 * c / n).toFixed(1) + '%)'; };

  const out = [
    ['ตัวชี้วัด (ส่วนร้านค้า)', 'ผล'],
    ['จำนวนผู้ทดสอบ (คน)', n],
    ['สำเร็จด้วยตนเอง n (%)', pct('สำเร็จด้วยตนเอง')],
    ['สำเร็จโดยมีผู้ช่วย n (%)', pct('สำเร็จโดยมีผู้ช่วย')],
    ['ไม่สำเร็จ n (%)', pct('ไม่สำเร็จ')],
    ['ความง่ายโดยรวม (1–5) เฉลี่ย (SD)', fmt(ease, 2)],
    ['ความมั่นใจในการใช้ด้วยตนเอง (1–5) เฉลี่ย (SD)', fmt(conf, 2)],
    ['คะแนน SUS (0–100) เฉลี่ย (SD)', fmt(sus, 2)],
    ['SUS มัธยฐาน', median(sus).toFixed(2)],
    ['', ''],
    ['รายภารกิจ', 'สำเร็จเอง / มีผู้ช่วย / ไม่สำเร็จ ; เวลาเฉลี่ย (วินาที)'],
  ];
  taskCols.forEach((c, i) => {
    const v = rows.map(r => r[c]);
    const t = rows.map(r => Number(r[timeCols[i]]));
    out.push([hdr[c].replace(' (ผู้วิจัยกรอก)', ''),
      RESULT_CHOICES.map(k => v.filter(x => x === k).length).join(' / ') + ' ; ' + mean(t).toFixed(1)]);
  });
  out.push(['', ''], ['รหัสผู้ทดสอบ', 'ผลรวม / SUS']);
  rows.forEach((r, i) => out.push([r[col('รหัสผู้ทดสอบ (ผู้วิจัยแจ้งให้ เช่น S01)')], overall[i] + ' / ' + sus[i]]));

  let s = ss.getSheetByName('สรุป');
  if (s) s.clear(); else s = ss.insertSheet('สรุป');
  s.getRange(1, 1, out.length, 2).setValues(out);
  s.autoResizeColumns(1, 2);
  Logger.log('สร้างแผ่นสรุปแล้ว: ' + ss.getUrl());
}
