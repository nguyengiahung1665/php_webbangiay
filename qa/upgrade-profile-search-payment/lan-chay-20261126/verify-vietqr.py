from binascii import crc_hqx
import json
from pathlib import Path

from PIL import Image
from reportlab.graphics.barcode import qrencoder

root = Path(__file__).resolve().parent
order = json.loads((root / 'browser-order.json').read_text(encoding='utf-8'))
image = Image.open(root / 'vietqr-qa.png').convert('RGB')
assert image.size == (285, 285)

def field(tag, value):
    return f'{tag}{len(value):02d}{value}'

recipient = field('00', '970415') + field('01', '000000001234')
route = field('00', 'A000000727') + field('01', recipient) + field('02', 'QRIBFTTA')
details = field('08', order['reference'])
payload = '000201010212' + field('38', route) + '5303704' + field('54', str(order['amount']))
payload += '5802VN' + field('62', details) + '6304'
payload += f'{crc_hqx(payload.encode("ascii"), 0xFFFF):04X}'

# Force byte mode and mask 0, matching the format information, in a separate implementation.
reference = qrencoder.QRCode(8, qrencoder.QRErrorCorrectLevel.L)
reference.addData(qrencoder.QR8bitByte(payload))
reference.makeImpl(False, 0)
assert reference.getModuleCount() == 49
actual = [[image.getpixel(((x + 4) * 5 + 2, (y + 4) * 5 + 2)) == (0, 0, 0)
           for x in range(49)] for y in range(49)]
mismatches = [(x, y) for y in range(49) for x in range(49) if actual[y][x] != reference.isDark(y, x)]
assert not mismatches, f'{len(mismatches)} sai biệt ma trận. Các ô đầu {mismatches[:12]}'
assert all(image.getpixel(point) == (255, 255, 255) for point in [(0,0), (284,0), (0,284), (284,284)])
proof = {'status': 'Đạt', 'modules_matched': 49 * 49, 'reference': order['reference'],
         'total_vnd': order['amount'], 'crc': payload[-4:], 'tool': 'Pillow / ReportLab'}
(root / 'vietqr-proof.json').write_text(json.dumps(proof, ensure_ascii=False, indent=2), encoding='utf-8')
print(json.dumps(proof, ensure_ascii=False))