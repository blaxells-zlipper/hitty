import java.nio.file.Files;
import java.nio.file.Path;
import java.util.Enumeration;
import java.util.zip.ZipEntry;
import java.util.zip.ZipFile;
import java.util.zip.ZipOutputStream;
import jdk.internal.org.objectweb.asm.ClassReader;
import jdk.internal.org.objectweb.asm.ClassVisitor;
import jdk.internal.org.objectweb.asm.ClassWriter;
import jdk.internal.org.objectweb.asm.Label;
import jdk.internal.org.objectweb.asm.MethodVisitor;
import jdk.internal.org.objectweb.asm.Opcodes;

/** Batches only the native execution entry points, leaving condition evaluation intact. */
public final class PatchWiredOrder implements Opcodes {
    static final String WIRED="com/eu/habbo/habbohotel/wired/WiredHandler.class";
    static final String HELPER="com/hitty/wired/OrderedWired";
    static final String ROOM="Lcom/eu/habbo/habbohotel/rooms/Room;";
    static final String EFFECT="Lcom/eu/habbo/habbohotel/items/interactions/InteractionWiredEffect;";
    static final String THREADING="com/eu/habbo/threading/ThreadPooling";
    static final String FUTURE="Ljava/util/concurrent/ScheduledFuture;";

    public static void main(String[] args) throws Exception {
        Path original=Path.of(args[0]), destination=Path.of(args[1]), classes=Path.of(args[2]);
        try (var source=new ZipFile(original.toFile());var target=new ZipOutputStream(Files.newOutputStream(destination))) {
            boolean alreadyPatched=source.getEntry(HELPER+".class")!=null;
            for (Enumeration<? extends ZipEntry> entries=source.entries();entries.hasMoreElements();) {
                var entry=entries.nextElement();
                var name=entry.getName();
                if (name.startsWith(HELPER)) continue;
                byte[] data;
                try (var input=source.getInputStream(entry)) { data=input.readAllBytes(); }
                add(target,name,name.equals(WIRED)&&!alreadyPatched?patch(data):data);
            }
            try (var helper=Files.newDirectoryStream(classes.resolve("com/hitty/wired"),"OrderedWired*.class")) {
                for (var entry:helper) add(target,"com/hitty/wired/"+entry.getFileName(),Files.readAllBytes(entry));
            }
        }
    }

    private static void add(ZipOutputStream zip,String name,byte[] data) throws Exception {
        zip.putNextEntry(new ZipEntry(name));
        zip.write(data);
        zip.closeEntry();
    }

    private static byte[] patch(byte[] bytes) {
        var reader=new ClassReader(bytes);
        var writer=new ClassWriter(reader,ClassWriter.COMPUTE_FRAMES|ClassWriter.COMPUTE_MAXS);
        var hooks=new int[2];
        reader.accept(new ClassVisitor(ASM8,writer) {
            @Override public MethodVisitor visitMethod(int access,String name,String desc,String signature,String[] exceptions) {
                var method=super.visitMethod(access,name,desc,signature,exceptions);
                if (name.equals("triggerEffect")) return new MethodVisitor(ASM8,method) {
                    @Override public void visitMethodInsn(int opcode,String owner,String name,String desc,boolean itf) {
                        if (owner.equals(THREADING)&&name.equals("run")&&desc.equals("(Ljava/lang/Runnable;J)"+FUTURE)) {
                            hooks[0]++;
                            visitVarInsn(ALOAD,2);
                            visitVarInsn(ALOAD,0);
                            super.visitMethodInsn(INVOKESTATIC,HELPER,"schedule","(L"+THREADING+";Ljava/lang/Runnable;J"+ROOM+EFFECT+")"+FUTURE,false);
                        } else super.visitMethodInsn(opcode,owner,name,desc,itf);
                    }
                };
                boolean batch=(name.equals("handle")||name.equals("handleCustomTrigger")||name.equals("executeEffectsAtTiles"))
                    && desc.endsWith("[Ljava/lang/Object;)Z");
                if (!batch) return method;
                hooks[1]++;
                return new MethodVisitor(ASM8,method) {
                    final Label start=new Label(),end=new Label(),failure=new Label(),finish=new Label();
                    @Override public void visitCode() {
                        super.visitCode();
                        visitMethodInsn(INVOKESTATIC,HELPER,"begin","()V",false);
                        visitLabel(start);
                    }
                    @Override public void visitInsn(int opcode) {
                        if (opcode==IRETURN) visitJumpInsn(GOTO,finish);
                        else super.visitInsn(opcode);
                    }
                    @Override public void visitMaxs(int stack,int locals) {
                        visitLabel(end);
                        visitTryCatchBlock(start,end,failure,"java/lang/Throwable");
                        visitLabel(failure);
                        visitMethodInsn(INVOKESTATIC,HELPER,"abort","()V",false);
                        super.visitInsn(ATHROW);
                        visitLabel(finish);
                        visitMethodInsn(INVOKESTATIC,HELPER,"end","()V",false);
                        super.visitInsn(IRETURN);
                        super.visitMaxs(stack,locals);
                    }
                };
            }
        },0);
        if (hooks[0]!=1||hooks[1]!=4) throw new IllegalStateException("Firma WIRED inesperada "+hooks[0]+"/"+hooks[1]);
        return writer.toByteArray();
    }
}
