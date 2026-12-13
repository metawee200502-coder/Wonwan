/**
 * สร้าง Google Form ทดสอบ Wonwan อัตโนมัติ (6 ฟอร์ม) พร้อม Google Sheet เก็บผลแยกฟอร์ม
 *  1) แบบทดสอบการใช้งาน: ผู้ใช้ทั่วไป (7 ภารกิจ + SUS)
 *  2) แบบทดสอบการใช้งาน: ร้านมือสองและสำนักพิมพ์ (5 ภารกิจ + SUS)
 *  3) แบบทดสอบการใช้งาน: ผู้ดูแลระบบ (6 ภารกิจ + SUS)
 *  4) A/B Testing Version A     5) A/B Testing Version B
 *  6) Heuristic Evaluation (ผู้ประเมิน)
 *
 * วิธีใช้: script.google.com > โครงการใหม่ > วางโค้ดนี้ > แก้ค่า CONFIG > รันทีละฟังก์ชัน (ครั้งแรกต้องกดอนุญาตสิทธิ์)
 *   createGeneralForm, createShopForm, createAdminForm, createAbFormA, createAbFormB, createHeuristicForm
 * ดูลิงก์ฟอร์มที่ Execution log (บันทึกการดำเนินการ) ด้านล่างหน้าโค้ด
 * หลังมีผู้ตอบแล้ว รัน addSusScores เพื่อเพิ่มคอลัมน์คะแนน SUS (0-100) ในชีตผลของแต่ละฟอร์ม
 */

const CONFIG = {
  SITE_URL: 'ใส่ลิงก์เว็บไซต์ Wonwan ที่ให้ทดสอบ',
  SITE_URL_A: 'ใส่ลิงก์ Version A',
  SITE_URL_B: 'ใส่ลิงก์ Version B',
  TEST_ACCOUNT_NOTE: 'ใส่ข้อมูลบัญชีทดสอบ (ถ้ามี) หรือให้สมัครด้วยตนเอง',
};

const SUS_ITEMS = [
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

const TASKS_GENERAL = [
  'สมัครสมาชิกหรือเข้าสู่ระบบ',
  'ค้นหาหนังสือที่ต้องการ',
  'เลือกดูหนังสือและรายละเอียด',
  'เลือกซื้อหนังสือและดำเนินการผ่านตะกร้าสินค้า',
  'ค้นหาและเลือกหนังสือสำหรับแลกเปลี่ยน',
  'ทดลองลงขายหนังสือ',
  'ทดลองใช้งาน Mood Match',
];
const TASKS_SHOP = [
  'เข้าสู่ระบบและเข้าหน้าจัดการร้าน',
  'ลงขายหนังสือโดยกรอกข้อมูลจากเลข ISBN',
  'แก้ไขราคาหรือจำนวนสินค้า',
  'ตรวจสอบคำสั่งซื้อและอัปเดตการจัดส่ง',
  'ตรวจสอบยอดขายและกระเป๋าเงินของร้าน',
];
const TASKS_ADMIN = [
  'เข้าสู่ระบบผู้ดูแลระบบ',
  'ตรวจสภาพหนังสือ (QC) และบันทึกผล',
  'จัดการข้อพิพาทหรือคำขอคืนเงิน',
  'ดูรายงานรายได้และส่งออกข้อมูล',
  'ตรวจบันทึกการทำงาน (Action Log)',
  'ตอบแชทสดช่วยเหลือผู้ใช้',
];

const HEURISTICS = [
  'H1 การมองเห็นสถานะของระบบ',
  'H2 ความสอดคล้องระหว่างระบบกับโลกจริง',
  'H3 ผู้ใช้ควบคุมและมีอิสระ',
  'H4 ความสม่ำเสมอและมาตรฐาน',
  'H5 การป้องกันข้อผิดพลาด',
  'H6 การจดจำดีกว่าการต้องจำ',
  'H7 ความยืดหยุ่นและประสิทธิภาพการใช้งาน',
  'H8 การออกแบบที่เรียบง่ายและมีสาระ',
  'H9 ช่วยผู้ใช้รู้จัก วินิจฉัย และแก้ไขข้อผิดพลาด',
  'H10 ความช่วยเหลือและเอกสารประกอบ',
];

// รันทีละฟอร์ม (แนะนำ ไม่เสี่ยงหมดเวลา) แต่ละฟังก์ชันสร้าง 1 ฟอร์ม แล้วดูลิงก์ใน Execution log
function createGeneralForm() {
  Logger.log(makeUsabilityForm({
    title: 'แบบทดสอบการใช้งาน Wonwan: ผู้ใช้ทั่วไป',
    tasks: TASKS_GENERAL,
    groups: ['นักศึกษา', 'ผู้อ่าน/ผู้ซื้อทั่วไป', 'อื่น ๆ'],
    groupLabel: 'ท่านเป็นผู้ใช้กลุ่มใด',
  }));
}
function createShopForm() {
  Logger.log(makeUsabilityForm({
    title: 'แบบทดสอบการใช้งาน Wonwan: ร้านมือสองและสำนักพิมพ์',
    tasks: TASKS_SHOP,
    groups: ['ร้านหนังสือมือสอง', 'สำนักพิมพ์'],
    groupLabel: 'ท่านเป็นผู้ขายประเภทใด',
  }));
}
function createAdminForm() {
  Logger.log(makeUsabilityForm({
    title: 'แบบทดสอบการใช้งาน Wonwan: ผู้ดูแลระบบ',
    tasks: TASKS_ADMIN,
    groups: ['ผู้ช่วยสอน/อาจารย์', 'นักศึกษา', 'อื่น ๆ'],
    groupLabel: 'ท่านเป็นผู้ทดสอบกลุ่มใด (สวมบทบาทผู้ดูแลระบบ)',
  }));
}
function createAbFormA() { Logger.log(makeAbForm('A', CONFIG.SITE_URL_A)); }
function createAbFormB() { Logger.log(makeAbForm('B', CONFIG.SITE_URL_B)); }
function createHeuristicForm() { Logger.log(makeHeuristicForm()); }

// ---------- ฟอร์มทดสอบการใช้งาน + SUS ----------
function makeUsabilityForm(o) {
  const form = FormApp.create(o.title);
  form.setDescription(
    'ขอเชิญร่วมทดสอบเว็บแอปพลิเคชัน Wonwan (แพลตฟอร์มซื้อขายและแลกเปลี่ยนหนังสือมือสอง) ' +
    'ใช้เวลาประมาณ 15–20 นาที ข้อมูลใช้เพื่อการวิจัยเท่านั้น ไม่ระบุตัวตน และท่านหยุดทำได้ทุกเมื่อ\n\n' +
    'เว็บไซต์ที่ใช้ทดสอบ: ' + CONFIG.SITE_URL + '\n' + CONFIG.TEST_ACCOUNT_NOTE
  ).setProgressBar(true);

  form.addCheckboxItem().setTitle('การยินยอมเข้าร่วม')
    .setChoiceValues(['ข้าพเจ้ายินยอมเข้าร่วมการทดสอบและให้ใช้ข้อมูลเพื่อการวิจัย']).setRequired(true);
  form.addTextItem().setTitle('รหัสผู้ทดสอบ (ผู้วิจัยแจ้งให้ เช่น U01 / S01 / A01)').setRequired(true);
  form.addMultipleChoiceItem().setTitle(o.groupLabel).setChoiceValues(o.groups).setRequired(true);
  form.addMultipleChoiceItem().setTitle('ประสบการณ์ซื้อขายหนังสือมือสองออนไลน์')
    .setChoiceValues(['ไม่เคย', 'เคยบ้าง', 'ทำเป็นประจำ']).setRequired(true);

  // ภารกิจ
  form.addPageBreakItem().setTitle('ภารกิจที่ต้องทำ');
  form.addSectionHeaderItem().setTitle('โปรดทำภารกิจด้วยตนเองตามลำดับ โดยไม่ต้องขอความช่วยเหลือ')
    .setHelpText(o.tasks.map((t, i) => (i + 1) + '. ' + t).join('\n'));

  const grid = form.addGridItem().setTitle('ผลการทำภารกิจแต่ละข้อ')
    .setRows(o.tasks.map((t, i) => 'ภารกิจ ' + (i + 1) + ': ' + t))
    .setColumns(['สำเร็จด้วยตนเอง', 'สำเร็จโดยมีผู้ช่วย', 'ไม่สำเร็จ'])
    .setRequired(true);

  const numValid = FormApp.createTextValidation().setHelpText('กรุณากรอกตัวเลข (วินาที)').requireNumber().build();
  o.tasks.forEach((t, i) => {
    form.addTextItem().setTitle('เวลาที่ใช้ในภารกิจ ' + (i + 1) + ' (วินาที โดยประมาณ)').setHelpText(t)
      .setValidation(numValid).setRequired(true);
  });
  form.addParagraphTextItem().setTitle('ข้อผิดพลาดหรือขั้นตอนที่สับสน (ระบุหมายเลขภารกิจ)').setRequired(false);

  // ความง่ายและความมั่นใจ
  form.addPageBreakItem().setTitle('ความคิดเห็นโดยรวม');
  form.addScaleItem().setTitle('ความง่ายในการใช้งานโดยรวม').setBounds(1, 5).setLabels('ยากมาก', 'ง่ายมาก').setRequired(true);
  form.addScaleItem().setTitle('ความมั่นใจในการใช้งานระบบด้วยตนเอง').setBounds(1, 5).setLabels('ไม่มั่นใจ', 'มั่นใจมาก').setRequired(true);
  form.addParagraphTextItem().setTitle('ส่วนที่ใช้งานยากหรือสับสน (ระบุหน้า/ฟังก์ชัน)').setRequired(false);

  // SUS
  form.addPageBreakItem().setTitle('แบบประเมิน System Usability Scale (SUS)')
    .setHelpText('1 = ไม่เห็นด้วยอย่างยิ่ง, 2 = ไม่เห็นด้วย, 3 = เฉย ๆ, 4 = เห็นด้วย, 5 = เห็นด้วยอย่างยิ่ง');
  form.addGridItem().setTitle('SUS')
    .setRows(SUS_ITEMS.map((t, i) => (i + 1) + '. ' + t))
    .setColumns(['1', '2', '3', '4', '5']).setRequired(true);
  form.addParagraphTextItem().setTitle('ข้อเสนอแนะเพิ่มเติม').setRequired(false);

  return finish(form, o.title);
}

// ---------- ฟอร์ม A/B ----------
function makeAbForm(ver, url) {
  const title = 'แบบทดสอบ A/B Wonwan: Version ' + ver;
  const form = FormApp.create(title);
  form.setDescription('กรุณาเปิดเว็บไซต์ Version ' + ver + ' ที่ลิงก์ด้านล่าง แล้วทำภารกิจตามลำดับ จับเวลาแต่ละภารกิจ (วินาที)\n' + url).setProgressBar(true);
  form.addCheckboxItem().setTitle('การยินยอมเข้าร่วม')
    .setChoiceValues(['ข้าพเจ้ายินยอมเข้าร่วมการทดสอบและให้ใช้ข้อมูลเพื่อการวิจัย']).setRequired(true);
  form.addTextItem().setTitle('รหัสผู้ทดสอบ (เช่น AB01)').setRequired(true);

  const numValid = FormApp.createTextValidation().setHelpText('กรุณากรอกตัวเลข (วินาที)').requireNumber().build();
  const tasks = [
    ['หน้าแรก', 'จากหน้านี้ กรุณาหาวิธีเริ่มต้นค้นหาหนังสือ', null],
    ['หน้าเลือกอ่านเล่มใหม่', 'กรุณาใช้ตัวกรองเพื่อค้นหาหนังสือที่ตรงกับความต้องการของคุณ', null],
    ['หน้ารายละเอียดหนังสือ', 'จากหน้านี้ กรุณาเลือกปุ่มที่คุณคิดว่าใช้สำหรับการซื้อหนังสือ', 'ปุ่มที่ท่านเลือกคือปุ่มอะไร (ระบุข้อความบนปุ่ม)'],
    ['หน้าลานแลกเปลี่ยน', 'จากหน้านี้ กรุณาบอกว่าคุณต้องทำอะไรเพื่อเริ่มการแลกเปลี่ยนหนังสือ', 'ท่านต้องทำอะไรเพื่อเริ่มแลกเปลี่ยน (ตอบสั้น ๆ)'],
  ];
  tasks.forEach((t, i) => {
    form.addPageBreakItem().setTitle('ภารกิจที่ ' + (i + 1) + ': ' + t[0]).setHelpText(t[1]);
    if (t[2]) form.addTextItem().setTitle('Task ' + (i + 1) + ' คำตอบ: ' + t[2]).setRequired(true);
    form.addTextItem().setTitle('Task ' + (i + 1) + ' เวลาที่ใช้ (วินาที)').setValidation(numValid).setRequired(true);
    form.addScaleItem().setTitle('Task ' + (i + 1) + ' ความง่าย').setBounds(1, 5).setLabels('ยากมาก', 'ง่ายมาก').setRequired(true);
    form.addScaleItem().setTitle('Task ' + (i + 1) + ' ความชัดเจน').setBounds(1, 5).setLabels('ไม่ชัดเจน', 'ชัดเจนมาก').setRequired(true);
  });
  form.addPageBreakItem().setTitle('ความคิดเห็นเพิ่มเติม');
  form.addParagraphTextItem().setTitle('ข้อเสนอแนะ').setRequired(false);
  return finish(form, title);
}

// ---------- ฟอร์ม Heuristic ----------
function makeHeuristicForm() {
  const title = 'แบบประเมินเชิงฮิวริสติก Wonwan (Nielsen 10 ข้อ)';
  const form = FormApp.create(title);
  form.setDescription(
    'ผู้ประเมินทดลองทำภารกิจของแต่ละส่วนของระบบ แล้วให้ระดับความรุนแรงของปัญหาตามหลัก 10 ข้อของ Nielsen\n' +
    'ระดับความรุนแรง: 0 = ไม่พบปัญหา, 1 = เล็กน้อย, 2 = ปานกลาง, 3 = สำคัญ, 4 = ร้ายแรงมาก\n' +
    'เว็บไซต์: ' + CONFIG.SITE_URL + '\nส่งฟอร์มนี้ 1 ครั้งต่อ 1 รอบและ 1 ส่วนของระบบ').setProgressBar(true);
  form.addTextItem().setTitle('รหัสผู้ประเมิน (เช่น H1)').setRequired(true);
  form.addMultipleChoiceItem().setTitle('ตำแหน่ง/บทบาทของผู้ประเมิน')
    .setChoiceValues(['นักพัฒนาเว็บ/แอปพลิเคชัน', 'นักศึกษา/ผู้เรียน UX/UI หรือ Digital Technology', 'ผู้ช่วยสอนและวิจัย']).setRequired(true);
  form.addMultipleChoiceItem().setTitle('ประสบการณ์ด้าน UX/UI')
    .setChoiceValues(['น้อยกว่า 1 ปี', '1–2 ปี', '3–5 ปี', 'มากกว่า 5 ปี']).setRequired(true);
  form.addMultipleChoiceItem().setTitle('รอบการประเมิน').setChoiceValues(['รอบที่ 1', 'รอบที่ 2']).setRequired(true);
  form.addMultipleChoiceItem().setTitle('ส่วนของระบบที่ประเมิน')
    .setChoiceValues(['ผู้ใช้ทั่วไป (7 ภารกิจ)', 'ร้านมือสองและสำนักพิมพ์ (5 ภารกิจ)', 'ผู้ดูแลระบบ (6 ภารกิจ)']).setRequired(true);
  form.addGridItem().setTitle('ระดับความรุนแรงของปัญหาแต่ละหลักการ')
    .setRows(HEURISTICS).setColumns(['0', '1', '2', '3', '4']).setRequired(true);
  form.addParagraphTextItem().setTitle('หน้าหรือฟังก์ชันที่พบปัญหา (ระบุหลักการข้อที่เกี่ยวข้อง)').setRequired(false);
  form.addParagraphTextItem().setTitle('ปัญหาที่ควรแก้ก่อน').setRequired(false);
  form.addParagraphTextItem().setTitle('ข้อเสนอแนะ').setRequired(false);
  return finish(form, title);
}

// ---------- ผูกชีตเก็บผล + คืนลิงก์ ----------
function finish(form, title) {
  const ss = SpreadsheetApp.create('ผลตอบ: ' + title);
  form.setDestination(FormApp.DestinationType.SPREADSHEET, ss.getId());
  const props = PropertiesService.getScriptProperties();
  const ids = JSON.parse(props.getProperty('sheets') || '[]');
  ids.push(ss.getId());
  props.setProperty('sheets', JSON.stringify(ids));
  return title + '\n  ฟอร์ม (ส่งให้ผู้ทดสอบ): ' + form.getPublishedUrl() +
    '\n  แก้ไขฟอร์ม: ' + form.getEditUrl() + '\n  ชีตผล: ' + ss.getUrl();
}

// ---------- เพิ่มคอลัมน์คะแนน SUS (รันหลังมีผู้ตอบ) ----------
function addSusScores() {
  const ids = JSON.parse(PropertiesService.getScriptProperties().getProperty('sheets') || '[]');
  ids.forEach(id => {
    const ss = SpreadsheetApp.openById(id);
    ss.getSheets().forEach(sh => {
      if (sh.getLastRow() < 1) return;
      const hdr = sh.getRange(1, 1, 1, sh.getLastColumn()).getValues()[0];
      const cols = [];
      hdr.forEach((h, i) => { if (String(h).indexOf('SUS [') === 0) cols.push(i + 1); });
      if (cols.length !== 10) return;
      if (hdr.indexOf('คะแนน SUS (0-100)') >= 0) return;
      const target = sh.getLastColumn() + 1;
      sh.getRange(1, target).setValue('คะแนน SUS (0-100)');
      const last = Math.max(sh.getLastRow(), 2);
      for (let r = 2; r <= last; r++) {
        const terms = cols.map((c, i) => {
          const a1 = sh.getRange(r, c).getA1Notation();
          return (i % 2 === 0) ? '(VALUE(' + a1 + ')-1)' : '(5-VALUE(' + a1 + '))';
        });
        const first = sh.getRange(r, cols[0]).getA1Notation();
        sh.getRange(r, target).setFormula('=IF(' + first + '="","",(' + terms.join('+') + ')*2.5)');
      }
    });
  });
}
